<?php

namespace App\Services\Orders;

use App\Models\Depot;
use App\Models\Integration;
use App\Models\Order;
use App\Models\OrderHistory;
use App\Models\User;
use App\Services\Notifications\AdminNotificationService;
use App\Support\Orders\OrderBarcodeService;
use App\Support\Roles\RoleCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class OrderWorkflowService
{
    public function __construct(private readonly OrderBarcodeService $barcodes)
    {
    }

    public function create(array $validated, array $context = []): Order
    {
        $shipper = $this->findShipper((int) $validated['shipper_id']);
        $exchangeSource = $this->resolveExchangeSource($validated, $context);

        if ($exchangeSource !== null && (int) $exchangeSource->shipper_id !== (int) $shipper->id) {
            throw new RuntimeException("L'expediteur de la commande d'echange doit etre le meme que celui de la commande source.");
        }

        $creationSource = $this->resolveCreationSource($context, $exchangeSource);
        $defaultDepotLabel = trim((string) ($context['default_depot_label'] ?? ''));

        return DB::transaction(function () use ($validated, $shipper, $exchangeSource, $creationSource, $defaultDepotLabel, $context) {
            $order = new Order();
            $this->fillEditableFields($order, $validated, $shipper);

            if ($exchangeSource !== null) {
                $order->is_exchange = true;
                $order->exchange_source_order_id = $exchangeSource->id;
            }

            $order->payment_status = 'Non payé';
            $order->payment_method = 'Cash';
            $order->current_depot = $defaultDepotLabel !== '' ? $defaultDepotLabel : $this->defaultDepotLabel();
            $order->shipper_delivered_rate = $this->resolveGovernorateRate($shipper, $order->city, 'delivery');
            $order->shipper_returned_rate = $this->resolveGovernorateRate($shipper, $order->city, 'return');
            $order->shipper_tax_rate = $shipper->tax_rate ?? 3;
            $order->integration_name = 'No Integration';
            $order->integration_status = null;
            $order->integration_barcode = null;
            $order->integration_delivered_rate = 5;
            $order->integration_returned_rate = 0;
            $order->tracking_enabled = false;
            $order->resend_requested_at = null;
            $order->order_status = 'En attente';
            $order->save();

            $this->barcodes->ensureExternalBarcode($order);

            $fieldChanges = [
                ['label' => 'Statut', 'old' => null, 'new' => $order->order_status],
                ['label' => 'Paiement', 'old' => null, 'new' => $order->payment_status],
            ];

            if ($exchangeSource !== null) {
                $fieldChanges[] = [
                    'label' => 'Commande source',
                    'old' => null,
                    'new' => $this->displayId($exchangeSource),
                ];
            }

            [$action, $title, $description] = $this->creationHistoryPayload(
                $creationSource,
                $exchangeSource,
                (string) ($context['import_file_name'] ?? '')
            );

            $this->recordHistory($order, $action, $title, $description, $fieldChanges);

            if ($exchangeSource !== null) {
                $this->recordHistory(
                    $exchangeSource,
                    'exchange_source_linked',
                    'Commande d’échange créée',
                    sprintf(
                        'Une commande d’échange %s a été créée à partir de cette commande.',
                        $this->displayId($order)
                    ),
                    [
                        [
                            'label' => 'Commande échange',
                            'old' => null,
                            'new' => $this->displayId($order),
                        ],
                    ]
                );
            }

            return $order;
        });
    }

    public function import(UploadedFile $file, array $defaults = []): array
    {
        $rows = $this->extractImportRows($file);

        if ($rows === []) {
            throw new RuntimeException('Aucune ligne exploitable n’a été détectée dans le fichier importé.');
        }

        $created = [];
        $skipped = [];

        foreach ($rows as $row) {
            try {
                $payload = $this->buildImportPayload($row['data'], $defaults);
                $this->validateImportPayload($payload);

                $created[] = $this->create($payload, [
                    'creation_source' => 'import',
                    'default_depot_label' => $payload['_default_depot_label'] ?? '',
                    'import_file_name' => $file->getClientOriginalName(),
                ]);
            } catch (RuntimeException $exception) {
                $skipped[] = [
                    'row' => $row['row_number'],
                    'reason' => $exception->getMessage(),
                ];
            }
        }

        if ($created === []) {
            throw new RuntimeException($this->buildImportFailureMessage($skipped));
        }

        return [
            'created_count' => count($created),
            'created_ids' => collect($created)->pluck('id')->all(),
            'skipped_count' => count($skipped),
            'skipped' => $skipped,
        ];
    }

    public function update(Order $order, array $validated): void
    {
        $shipper = $this->findShipper((int) $validated['shipper_id']);
        $trackedFields = $this->editableTrackedFields();

        $before = $this->snapshot($order, $trackedFields);
        $this->fillEditableFields($order, $validated, $shipper);
        $order->save();
        $this->barcodes->ensureExternalBarcode($order);

        $changes = $this->buildChangeSet($before, $this->snapshot($order, $trackedFields));

        if ($changes !== []) {
            $this->recordHistory(
                $order,
                'updated',
                'Commande modifiée',
                'Les informations principales de la commande ont été mises à jour.',
                $changes
            );
        }
    }

    public function updateShipperPrice(Order $order, User $shipper, float $newTotal): void
    {
        $oldTotal = (float) $order->total;
        $newTotal = round($newTotal, 2);

        if ($oldTotal === $newTotal) {
            return;
        }

        $order->total = $newTotal;
        $order->save();

        $this->recordHistory(
            $order,
            'shipper_price_updated',
            'Montant modifié par l’expéditeur',
            'Le montant COD a été modifié depuis le portail expéditeur.',
            [
                [
                    'label' => 'Montant',
                    'old' => number_format($oldTotal, 2, '.', ''),
                    'new' => number_format($newTotal, 2, '.', ''),
                ],
            ]
        );

        app(AdminNotificationService::class)->forShipperPriceChanged($order, $shipper, $oldTotal, $newTotal);
    }

    public function updateStatus(Order $order, array $validated): void
    {
        $oldStatus = $order->order_status;
        $oldSubStatus = $order->sub_status;
        $newStatus = $validated['order_status'];
        $newSubStatus = trim((string) ($validated['sub_status'] ?? '')) ?: null;

        if ($oldStatus === $newStatus && $oldSubStatus === $newSubStatus) {
            return;
        }

        $order->order_status = $newStatus;
        $order->sub_status = $newSubStatus;
        $order->save();

        $changes = [];

        if ($oldStatus !== $newStatus) {
            $changes[] = ['label' => 'Statut', 'old' => $oldStatus, 'new' => $newStatus];
        }

        if ($oldSubStatus !== $newSubStatus) {
            $changes[] = ['label' => 'Sous-statut', 'old' => $oldSubStatus, 'new' => $newSubStatus];
        }

        $this->recordHistory(
            $order,
            'status_updated',
            'Statut mis à jour',
            sprintf('Le statut est passé de %s à %s.', $oldStatus, $newStatus),
            $changes,
            $validated['private_note'] ?? null
        );

        app(AdminNotificationService::class)->forOrderStatus($order, $oldStatus, $newStatus, $newSubStatus);
    }

    public function updateSensitive(Order $order, array $validated, bool $trackingEnabled, bool $resendIntegration): void
    {
        $trackedFields = $this->sensitiveTrackedFields();
        $before = $this->snapshot($order, $trackedFields);
        $resolvedIntegrationId = $this->resolveIntegrationId($validated['integration_name']);

        $order->current_depot = $validated['current_depot'];
        $order->payment_status = $validated['payment_status'];
        $order->payment_method = $validated['payment_method'];
        $order->shipper_delivered_rate = $validated['shipper_delivered_rate'];
        $order->shipper_returned_rate = $validated['shipper_returned_rate'];
        $order->shipper_tax_rate = $validated['shipper_tax_rate'];
        $order->integration_name = $validated['integration_name'];
        $order->integration_id = $resolvedIntegrationId;
        $order->integration_delivered_rate = $validated['integration_delivered_rate'];
        $order->integration_returned_rate = $validated['integration_returned_rate'];
        $order->tracking_enabled = $trackingEnabled;

        if ($resolvedIntegrationId === null) {
            $order->integration_status = null;
            $order->integration_barcode = null;
            $order->integration_sent_at = null;
            $order->integration_received_at = null;
            $order->integration_payment_confirmed_at = null;
        } else {
            $order->integration_status = $order->integration_status ?: 'linked';
            $order->integration_barcode = trim((string) ($validated['integration_barcode'] ?? '')) ?: null;
        }

        if ($resendIntegration) {
            $order->resend_requested_at = now();
        }

        $order->save();

        $changes = $this->buildChangeSet($before, $this->snapshot($order, $trackedFields));

        if ($resendIntegration) {
            $changes[] = [
                'label' => 'Resend integration',
                'old' => null,
                'new' => $order->resend_requested_at?->format('d/m/Y H:i'),
            ];
        }

        if ($changes !== []) {
            $this->recordHistory(
                $order,
                'sensitive_updated',
                'Champs sensibles mis à jour',
                'Dépôt, paiements, tarifs et intégration ont été ajustés.',
                $changes
            );
        }
    }

    public function delete(Order $order): array
    {
        if ($order->runsheets()->where('runsheets.status', 'open')->exists()) {
            throw new RuntimeException('Impossible de supprimer une commande deja presente dans une runsheet ouverte.');
        }

        if ($order->returnOperations()->whereIn('return_operations.status', ['open', 'closed'])->exists()) {
            throw new RuntimeException('Impossible de supprimer une commande deja engagee dans une operation retour.');
        }

        $deleted = [
            'label' => '#' . $order->id,
            'client' => $order->client_name,
        ];

        $order->delete();

        return $deleted;
    }

    private function fillEditableFields(Order $order, array $validated, User $shipper): void
    {
        $order->shipper_id = $shipper->id;
        $order->sender = $shipper->name;
        $order->is_exchange = (bool) ($validated['is_exchange'] ?? false);
        $order->client_name = $validated['client_name'];
        $order->phone = $validated['phone'];
        $order->city = $validated['city'];
        $order->locality = $validated['locality'] ?? null;
        $order->address = $validated['address'] ?? null;
        $order->quantity = $validated['quantity'];
        $order->package_count = !empty($validated['multi_package'])
            ? max(2, (int) $validated['package_count'])
            : (int) $validated['package_count'];
        $order->items_count = $validated['items_count'] ?? $validated['package_count'];
        $order->content = $validated['content'] ?? null;
        $order->package_type = $validated['package_type'] ?? null;
        $order->internal_reference = $validated['internal_reference'] ?? null;
        $order->notes = $validated['notes'] ?? null;
        $order->private_note = $validated['private_note'] ?? null;
        $order->external_barcode = trim((string) ($validated['external_barcode'] ?? '')) ?: null;
        $order->allow_open = (bool) ($validated['allow_open'] ?? false);
        $order->fragile = (bool) ($validated['fragile'] ?? false);
        $order->free_delivery = (bool) ($validated['free_delivery'] ?? false);
        $order->total = $validated['total'];
    }

    private function findShipper(int $shipperId): User
    {
        return $this->shippersQuery()->findOrFail($shipperId);
    }

    private function shippersQuery(): Builder
    {
        return User::query()->whereIn('role', RoleCatalog::shipperPortalValues());
    }

    private function defaultDepotLabel(): string
    {
        $defaultDepot = Depot::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->first();

        return $defaultDepot?->displayLabel() ?? 'IZO-1 - Dépôt Wassili Route';
    }

    private function resolveGovernorateRate(User $shipper, ?string $city, string $type): float
    {
        $normalizedCity = $this->normalizeGovernorateKey($city);
        $rates = $type === 'return'
            ? ($shipper->governorate_return_rates ?? [])
            : ($shipper->governorate_delivery_rates ?? []);

        if ($normalizedCity !== '' && is_array($rates)) {
            foreach ($rates as $governorate => $value) {
                if ($this->normalizeGovernorateKey((string) $governorate) === $normalizedCity && $value !== null && $value !== '') {
                    return (float) $value;
                }
            }
        }

        return (float) ($type === 'return'
            ? ($shipper->returned_rate ?? 4)
            : ($shipper->delivered_rate ?? 8));
    }

    private function normalizeGovernorateKey(?string $value): string
    {
        return mb_strtolower(trim((string) $value));
    }

    private function resolveIntegrationId(?string $integrationName): ?int
    {
        $name = trim((string) $integrationName);

        if ($name === '' || in_array($name, ['No Integration', 'Manual API'], true)) {
            return null;
        }

        return Integration::query()->where('name', $name)->value('id');
    }

    private function editableTrackedFields(): array
    {
        return [
            'shipper_id' => 'Expéditeur',
            'client_name' => 'Client',
            'phone' => 'Téléphone',
            'city' => 'Ville',
            'address' => 'Adresse',
            'quantity' => 'Quantité',
            'total' => 'Montant',
            'package_count' => 'Colis',
            'items_count' => 'Articles',
            'content' => 'Contenu',
            'notes' => 'Notes',
            'private_note' => 'Note privée',
            'external_barcode' => 'Code-barres',
            'internal_reference' => 'Référence interne',
            'package_type' => 'Type de colis',
            'allow_open' => 'Ouverture autorisée',
            'fragile' => 'Fragile',
            'free_delivery' => 'Livraison gratuite',
            'is_exchange' => 'Échange',
        ];
    }

    private function sensitiveTrackedFields(): array
    {
        return [
            'current_depot' => 'Dépôt',
            'payment_status' => 'Paiement',
            'payment_method' => 'Mode de paiement',
            'shipper_delivered_rate' => 'Tarif livré',
            'shipper_returned_rate' => 'Tarif retourné',
            'shipper_tax_rate' => 'Taxe expéditeur',
            'integration_name' => 'Intégration',
            'integration_barcode' => 'Code intégration',
            'integration_delivered_rate' => 'Tarif intégration livré',
            'integration_returned_rate' => 'Tarif intégration retourné',
            'tracking_enabled' => 'Tracking',
        ];
    }

    private function snapshot(Order $order, array $fields): array
    {
        $shipperName = $order->sender ?: optional($order->shipper)->name;

        $source = [
            'shipper_id' => $shipperName,
            'client_name' => $order->client_name,
            'phone' => $order->phone,
            'city' => $order->city,
            'address' => $order->address,
            'quantity' => $order->quantity,
            'total' => number_format((float) $order->total, 2, '.', ''),
            'package_count' => $order->package_count,
            'items_count' => $order->items_count,
            'content' => $order->content,
            'package_type' => $order->package_type,
            'internal_reference' => $order->internal_reference,
            'notes' => $order->notes,
            'private_note' => $order->private_note,
            'external_barcode' => $order->external_barcode,
            'allow_open' => $order->allow_open ? 'Oui' : 'Non',
            'fragile' => $order->fragile ? 'Oui' : 'Non',
            'free_delivery' => $order->free_delivery ? 'Oui' : 'Non',
            'is_exchange' => $order->is_exchange ? 'Oui' : 'Non',
            'current_depot' => $order->current_depot,
            'payment_status' => $order->payment_status,
            'payment_method' => $order->payment_method,
            'shipper_delivered_rate' => number_format((float) $order->shipper_delivered_rate, 2, '.', ''),
            'shipper_returned_rate' => number_format((float) $order->shipper_returned_rate, 2, '.', ''),
            'shipper_tax_rate' => number_format((float) $order->shipper_tax_rate, 2, '.', ''),
            'integration_name' => $order->integration_name,
            'integration_barcode' => $order->integration_barcode,
            'integration_delivered_rate' => number_format((float) $order->integration_delivered_rate, 2, '.', ''),
            'integration_returned_rate' => number_format((float) $order->integration_returned_rate, 2, '.', ''),
            'tracking_enabled' => $order->tracking_enabled ? 'Oui' : 'Non',
        ];

        $snapshot = [];

        foreach ($fields as $field => $label) {
            $snapshot[$field] = ['label' => $label, 'value' => $source[$field] ?? null];
        }

        return $snapshot;
    }

    private function buildChangeSet(array $before, array $after): array
    {
        $changes = [];

        foreach ($after as $field => $payload) {
            $oldValue = $before[$field]['value'] ?? null;
            $newValue = $payload['value'] ?? null;

            if ((string) $oldValue === (string) $newValue) {
                continue;
            }

            $changes[] = ['label' => $payload['label'], 'old' => $oldValue, 'new' => $newValue];
        }

        return $changes;
    }

    private function recordHistory(
        Order $order,
        string $action,
        string $title,
        ?string $description = null,
        array $fieldChanges = [],
        ?string $privateNote = null
    ): void {
        OrderHistory::create([
            'order_id' => $order->id,
            'actor_id' => auth()->id(),
            'action' => $action,
            'title' => $title,
            'description' => $description,
            'field_changes' => $fieldChanges === [] ? null : $fieldChanges,
            'private_note' => $privateNote,
        ]);
    }

    private function resolveExchangeSource(array $validated, array $context): ?Order
    {
        if (($context['exchange_source_order'] ?? null) instanceof Order) {
            return $context['exchange_source_order'];
        }

        $sourceId = (int) ($validated['exchange_source_order_id'] ?? 0);

        if ($sourceId <= 0) {
            return null;
        }

        return Order::query()->findOrFail($sourceId);
    }

    private function resolveCreationSource(array $context, ?Order $exchangeSource): string
    {
        $source = trim((string) ($context['creation_source'] ?? ''));

        if ($source !== '') {
            return $source;
        }

        return $exchangeSource !== null ? 'exchange' : 'manual';
    }

    private function creationHistoryPayload(string $creationSource, ?Order $exchangeSource, string $importFileName): array
    {
        return match ($creationSource) {
            'import' => [
                'imported',
                'Commande importée',
                $importFileName !== ''
                    ? sprintf('Commande créée depuis le fichier %s.', $importFileName)
                    : 'Commande créée depuis un import de masse.',
            ],
            'exchange' => [
                'exchange_created',
                'Commande d’échange créée',
                $exchangeSource !== null
                    ? sprintf(
                        'Commande d’échange créée depuis la commande source %s.',
                        $this->displayId($exchangeSource)
                    )
                    : 'Commande d’échange créée.',
            ],
            default => [
                'created',
                'Commande créée',
                'Nouvelle commande enregistrée dans la plateforme.',
            ],
        };
    }

    private function displayId(Order $order): string
    {
        return '#' . str_pad((string) $order->id, 7, '0', STR_PAD_LEFT);
    }

    private function extractImportRows(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (!in_array($extension, ['csv', 'xlsx', 'xls'], true)) {
            throw new RuntimeException('Format invalide. Utilisez un fichier CSV ou Excel.');
        }

        $rawRows = $extension === 'csv'
            ? $this->extractCsvRows($file)
            : $this->extractSpreadsheetRows($file);

        $headerIndex = null;
        $headerMap = [];

        foreach ($rawRows as $index => $row) {
            if ($this->rowIsEmpty($row['cells'])) {
                continue;
            }

            $headerIndex = $index;
            $headerMap = $this->mapImportHeaders($row['cells']);
            break;
        }

        if ($headerIndex === null || $headerMap === []) {
            throw new RuntimeException('Impossible de détecter les colonnes du fichier importé.');
        }

        $rows = [];

        foreach (array_slice($rawRows, $headerIndex + 1) as $row) {
            if ($this->rowIsEmpty($row['cells'])) {
                continue;
            }

            $mapped = [];

            foreach ($headerMap as $columnIndex => $field) {
                if ($field === null) {
                    continue;
                }

                $mapped[$field] = $row['cells'][$columnIndex] ?? null;
            }

            $rows[] = [
                'row_number' => $row['row_number'],
                'data' => $mapped,
            ];
        }

        return $rows;
    }

    private function extractCsvRows(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'rb');

        if ($handle === false) {
            throw new RuntimeException('Impossible de lire le fichier CSV importé.');
        }

        $firstLine = fgets($handle);
        rewind($handle);

        $delimiter = $this->detectCsvDelimiter((string) $firstLine);
        $rows = [];
        $rowNumber = 1;

        while (($cells = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rows[] = [
                'row_number' => $rowNumber,
                'cells' => array_map(fn ($cell) => $this->normalizeImportedCell($cell), $cells),
            ];
            $rowNumber++;
        }

        fclose($handle);

        return $rows;
    }

    private function extractSpreadsheetRows(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = [];

        foreach ($sheet->toArray('', false, false, false) as $index => $cells) {
            $rows[] = [
                'row_number' => $index + 1,
                'cells' => array_map(fn ($cell) => $this->normalizeImportedCell($cell), $cells),
            ];
        }

        return $rows;
    }

    private function detectCsvDelimiter(string $line): string
    {
        $cleanLine = preg_replace('/^\xEF\xBB\xBF/', '', $line) ?? $line;
        $candidates = [';' => substr_count($cleanLine, ';'), ',' => substr_count($cleanLine, ','), "\t" => substr_count($cleanLine, "\t")];
        arsort($candidates);
        $delimiter = array_key_first($candidates);

        return $candidates[$delimiter] > 0 ? $delimiter : ',';
    }

    private function normalizeImportedCell(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return trim((string) $value);
    }

    private function rowIsEmpty(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function mapImportHeaders(array $headerCells): array
    {
        $aliases = [];

        foreach ($this->importColumnAliases() as $field => $values) {
            foreach ($values as $alias) {
                $aliases[$this->normalizeImportHeader($alias)] = $field;
            }
        }

        $headerMap = [];

        foreach ($headerCells as $index => $cell) {
            $normalized = $this->normalizeImportHeader((string) $cell);
            $headerMap[$index] = $aliases[$normalized] ?? null;
        }

        return $headerMap;
    }

    private function normalizeImportHeader(string $value): string
    {
        return (string) Str::of($value)
            ->ascii()
            ->lower()
            ->replace(["\u{00A0}", '-', '/', '\\'], ' ')
            ->replaceMatches('/[^a-z0-9]+/', '_')
            ->trim('_');
    }

    private function importColumnAliases(): array
    {
        return [
            'client_name' => ['nom', 'nom_client', 'client', 'client_name', 'name'],
            'phone' => ['telephone', 'telephone_1', 'tel', 'phone', 'numero_telephone', 'telephone_principal', 'telephone_client'],
            'secondary_phone' => ['telephone2', 'telephone_2', 'phone2', 'secondary_phone', 'deuxieme_telephone', 'telephone_client_secondaire'],
            'address' => ['adresse', 'address', 'adresse_client'],
            'city' => ['ville', 'city', 'gouvernorat_destination'],
            'locality' => ['localite', 'locality', 'zone', 'delegation', 'localite_destination', 'delegation_destination'],
            'quantity' => ['quantite', 'quantity', 'qte'],
            'total' => ['montant_total', 'total', 'montant', 'prix_total', 'cod_amount', 'prix'],
            'content' => ['contenu', 'content', 'designation', 'designation_produit', 'produit', 'article'],
            'notes' => ['note', 'notes', 'instructions', 'instruction'],
            'private_note' => ['note_privee', 'private_note', 'commentaire_interne'],
            'external_barcode' => ['code_barres_externe', 'external_barcode', 'barcode', 'code_barre'],
            'internal_reference' => ['reference_interne', 'internal_reference', 'reference'],
            'package_count' => ['nombre_de_colis', 'package_count', 'colis', 'packages'],
            'items_count' => ['nombre_d_articles', 'items_count', 'articles', 'items'],
            'package_type' => ['type_de_colis', 'package_type', 'type_colis', 'type'],
            'is_exchange' => ['echange', 'is_exchange', 'exchange'],
            'allow_open' => ['autoriser_ouverture', 'allow_open', 'allow_opening', 'ouverture_possible'],
            'fragile' => ['fragile'],
            'free_delivery' => ['livraison_gratuite', 'free_delivery'],
            'shipper_id' => ['shipper_id', 'expediteur_id'],
            'shipper_name' => ['expediteur', 'shipper', 'shipper_name', 'sender'],
            'shipper_email' => ['expediteur_email', 'shipper_email', 'email_expediteur'],
            'current_depot' => ['depot', 'current_depot'],
            'exchange_source_order_id' => ['exchange_source_order_id', 'source_order_id', 'commande_source_id'],
        ];
    }

    private function buildImportPayload(array $row, array $defaults): array
    {
        $packageCount = $this->parsePositiveInteger($row['package_count'] ?? null, 'nombre de colis', 1);
        $quantity = $this->parsePositiveInteger($row['quantity'] ?? null, 'quantité', 1);
        $itemsCount = $this->parsePositiveInteger($row['items_count'] ?? null, "nombre d'articles", $packageCount);
        $exchangeSourceId = $this->resolveImportExchangeSourceId($row);
        $privateNote = $this->appendSecondaryPhoneNote(
            $row['private_note'] ?? null,
            $row['secondary_phone'] ?? null
        );

        return [
            'shipper_id' => $this->resolveImportShipperId($row, $defaults),
            'exchange_source_order_id' => $exchangeSourceId,
            'is_exchange' => $exchangeSourceId !== null || $this->parseBoolean($row['is_exchange'] ?? null),
            'client_name' => $this->requireImportString($row['client_name'] ?? null, 'nom client'),
            'phone' => $this->requireImportString($row['phone'] ?? null, 'téléphone'),
            'city' => $this->requireImportString($row['city'] ?? null, 'ville'),
            'locality' => $this->nullableImportString($row['locality'] ?? null),
            'address' => $this->nullableImportString($row['address'] ?? null),
            'quantity' => $quantity,
            'total' => $this->parseAmount($row['total'] ?? null),
            'package_count' => $packageCount,
            'multi_package' => $packageCount > 1,
            'items_count' => $itemsCount,
            'content' => $this->requireImportString($row['content'] ?? null, 'contenu'),
            'package_type' => $this->normalizePackageType($row['package_type'] ?? null),
            'internal_reference' => $this->nullableImportString($row['internal_reference'] ?? null),
            'notes' => $this->nullableImportString($row['notes'] ?? null),
            'private_note' => $privateNote,
            'external_barcode' => $this->nullableImportString($row['external_barcode'] ?? null),
            'allow_open' => $this->parseBoolean($row['allow_open'] ?? null),
            'fragile' => $this->parseBoolean($row['fragile'] ?? null),
            'free_delivery' => $this->parseBoolean($row['free_delivery'] ?? null),
            '_default_depot_label' => $this->resolveImportDepotLabel($row, $defaults),
        ];
    }

    private function resolveImportShipperId(array $row, array $defaults): int
    {
        $defaultShipperId = (int) ($defaults['default_shipper_id'] ?? 0);

        if ($defaultShipperId > 0) {
            return $this->findShipper($defaultShipperId)->id;
        }

        $rowShipperId = trim((string) ($row['shipper_id'] ?? ''));

        if ($rowShipperId !== '') {
            if (!ctype_digit($rowShipperId)) {
                throw new RuntimeException("L'expéditeur doit être référencé par un identifiant numérique.");
            }

            return $this->findShipper((int) $rowShipperId)->id;
        }

        $shipperEmail = trim((string) ($row['shipper_email'] ?? ''));

        if ($shipperEmail !== '') {
            $shipper = $this->shippersQuery()
                ->whereRaw('LOWER(email) = ?', [Str::lower($shipperEmail)])
                ->first();

            if ($shipper !== null) {
                return $shipper->id;
            }
        }

        $shipperName = trim((string) ($row['shipper_name'] ?? ''));

        if ($shipperName !== '') {
            $shipper = $this->shippersQuery()
                ->whereRaw('LOWER(name) = ?', [Str::lower($shipperName)])
                ->first();

            if ($shipper !== null) {
                return $shipper->id;
            }
        }

        throw new RuntimeException("Aucun expéditeur détecté. Sélectionnez un expéditeur par défaut ou ajoutez une colonne expéditeur.");
    }

    private function resolveImportExchangeSourceId(array $row): ?int
    {
        $value = trim((string) ($row['exchange_source_order_id'] ?? ''));

        if ($value === '') {
            return null;
        }

        if (!ctype_digit($value)) {
            throw new RuntimeException("La commande source d'échange doit être un identifiant numérique.");
        }

        return (int) $value;
    }

    private function resolveImportDepotLabel(array $row, array $defaults): string
    {
        $rowDepot = trim((string) ($row['current_depot'] ?? ''));

        if ($rowDepot !== '') {
            return $rowDepot;
        }

        $defaultDepotId = (int) ($defaults['default_depot_id'] ?? 0);

        if ($defaultDepotId > 0) {
            $depot = Depot::query()->active()->find($defaultDepotId);

            if ($depot !== null) {
                return $depot->displayLabel();
            }
        }

        return $this->defaultDepotLabel();
    }

    private function validateImportPayload(array $payload): void
    {
        $validator = Validator::make(
            array_diff_key($payload, ['_default_depot_label' => true]),
            [
                'shipper_id' => [
                    'required',
                    'integer',
                    Rule::exists('users', 'id')->where(function ($query) {
                        $query->whereIn('role', RoleCatalog::shipperPortalValues());
                    }),
                ],
                'exchange_source_order_id' => ['nullable', 'integer', 'exists:orders,id'],
                'is_exchange' => ['nullable', 'boolean'],
                'client_name' => ['required', 'string', 'max:255'],
                'phone' => ['required', 'string', 'max:50'],
                'city' => ['required', 'string', 'max:255'],
                'locality' => ['nullable', 'string', 'max:255'],
                'address' => ['nullable', 'string', 'max:1000'],
                'quantity' => ['required', 'integer', 'min:1'],
                'total' => ['required', 'numeric', 'min:0'],
                'package_count' => ['required', 'integer', 'min:1'],
                'multi_package' => ['nullable', 'boolean'],
                'items_count' => ['nullable', 'integer', 'min:1'],
                'content' => ['required', 'string', 'max:2000'],
                'package_type' => ['required', 'string', Rule::in(['Petit', 'Moyen', 'Grand'])],
                'internal_reference' => ['nullable', 'string', 'max:255'],
                'notes' => ['nullable', 'string', 'max:2000'],
                'private_note' => ['nullable', 'string', 'max:2000'],
                'external_barcode' => ['nullable', 'string', 'max:255', Rule::unique('orders', 'external_barcode')],
                'allow_open' => ['nullable', 'boolean'],
                'fragile' => ['nullable', 'boolean'],
                'free_delivery' => ['nullable', 'boolean'],
            ]
        );

        if ($validator->fails()) {
            throw new RuntimeException(implode(' ', $validator->errors()->all()));
        }
    }

    private function requireImportString(mixed $value, string $fieldLabel): string
    {
        $normalized = trim((string) $value);

        if ($normalized === '') {
            throw new RuntimeException(sprintf('Le champ %s est obligatoire pour l’import.', $fieldLabel));
        }

        return $normalized;
    }

    private function nullableImportString(mixed $value): ?string
    {
        $normalized = trim((string) $value);
        return $normalized !== '' ? $normalized : null;
    }

    private function parsePositiveInteger(mixed $value, string $fieldLabel, ?int $fallback = null): int
    {
        $normalized = trim((string) $value);

        if ($normalized === '') {
            if ($fallback !== null) {
                return $fallback;
            }

            throw new RuntimeException(sprintf('Le champ %s est manquant.', $fieldLabel));
        }

        if (!is_numeric($normalized)) {
            throw new RuntimeException(sprintf('Le champ %s doit être numérique.', $fieldLabel));
        }

        $number = (int) round((float) $normalized);

        if ($number <= 0) {
            throw new RuntimeException(sprintf('Le champ %s doit être supérieur à zéro.', $fieldLabel));
        }

        return $number;
    }

    private function parseAmount(mixed $value): float
    {
        $normalized = trim((string) $value);

        if ($normalized === '') {
            throw new RuntimeException("Le champ montant_total est obligatoire pour l'import.");
        }

        $normalized = str_replace(["\u{00A0}", ' '], '', $normalized);

        if (str_contains($normalized, ',') && str_contains($normalized, '.')) {
            if ((int) strrpos($normalized, ',') > (int) strrpos($normalized, '.')) {
                $normalized = str_replace('.', '', $normalized);
                $normalized = str_replace(',', '.', $normalized);
            } else {
                $normalized = str_replace(',', '', $normalized);
            }
        } else {
            $normalized = str_replace(',', '.', $normalized);
        }

        if (!is_numeric($normalized)) {
            throw new RuntimeException("Le champ montant_total n'est pas un nombre valide.");
        }

        return round((float) $normalized, 2);
    }

    private function parseBoolean(mixed $value, bool $default = false): bool
    {
        $normalized = Str::lower(trim((string) $value));

        if ($normalized === '') {
            return $default;
        }

        if (in_array($normalized, ['1', 'true', 'oui', 'yes', 'y', 'on', 'x'], true)) {
            return true;
        }

        if (in_array($normalized, ['0', 'false', 'non', 'no', 'off'], true)) {
            return false;
        }

        return $default;
    }

    private function normalizePackageType(mixed $value): string
    {
        $normalized = Str::lower(trim((string) $value));

        if ($normalized === '') {
            return 'Petit';
        }

        return match ($normalized) {
            'petit', 'small', 's', 'mini' => 'Petit',
            'moyen', 'medium', 'm' => 'Moyen',
            'grand', 'large', 'l', 'xl' => 'Grand',
            default => 'Petit',
        };
    }

    private function appendSecondaryPhoneNote(mixed $privateNote, mixed $secondaryPhone): ?string
    {
        $note = trim((string) $privateNote);
        $phone = trim((string) $secondaryPhone);

        if ($phone === '') {
            return $note !== '' ? $note : null;
        }

        $phoneNote = 'Téléphone secondaire : ' . $phone;

        if ($note === '') {
            return $phoneNote;
        }

        return $note . "\n" . $phoneNote;
    }

    private function buildImportFailureMessage(array $skipped): string
    {
        if ($skipped === []) {
            return "Aucune commande n'a pu être importée.";
        }

        $lines = [];

        foreach (array_slice($skipped, 0, 5) as $item) {
            $lines[] = sprintf('Ligne %d : %s', (int) $item['row'], (string) $item['reason']);
        }

        $suffix = count($skipped) > 5 ? ' …' : '';

        return "Aucune commande n'a pu être importée. " . implode(' | ', $lines) . $suffix;
    }
}
