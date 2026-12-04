<?php

namespace App\Services\Transfers;

use App\Models\Depot;
use App\Models\Order;
use App\Models\OrderHistory;
use App\Models\TransferDiscrepancy;
use App\Models\TransferLoading;
use App\Models\TransferManifest;
use App\Models\TransferScanEvent;
use App\Models\TransferScanSession;
use App\Models\TransferUnloadEvent;
use App\Models\User;
use App\Services\Integrations\IntegrationCatalogService;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class TransferService
{
    private const HUB_CITY = 'Sousse';

    /** Les 8 depots hub  seules destinations autorisees pour les manifestes */
    private const HUB_DEPOT_CITIES = [
        'Sousse', 'Tunis', 'Nabeul', 'Sfax',
        'Gafsa', 'Jendouba', 'Medenine', 'Bizerte', 'Kairouan',
    ];

    private const MANIFEST_ACTIVE_STATUSES = ['planned', 'in_scan', 'in_transit'];

    private const MANIFEST_STATUSES = [
        'planned' => 'Planifie',
        'in_scan' => 'En cours scan',
        'in_transit' => 'En transit',
        'closed' => 'Cloture',
    ];

    private const MANIFEST_TYPES = [
        'delivery' => 'Livraison',
        'return' => 'Retour',
    ];

    private const LOADING_STATUSES = [
        'loading' => 'En chargement',
        'en_route' => 'En route',
        'arrived' => 'Arrive',
    ];

    private const DISCREPANCY_TYPES = [
        'missing' => 'Manquant',
        'wrong_lot' => 'Mauvais lot',
        'found' => 'Retrouve',
        'scan_error' => 'Erreur scan',
    ];

    private const INVESTIGATION_STATUSES = [
        'investigating' => 'Investigation',
        'corrected' => 'Corrige',
        'found' => 'Retrouve',
        'closed' => 'Cloture',
    ];

    public function manifestsPageData(User $user, array $filters = []): array
    {
        $context = $this->contextFor($user, isset($filters['depot_id']) ? (int) $filters['depot_id'] : null);
        $query = $this->visibleManifestQuery($context)
            ->with([
                'originDepot:id,name,code,region,location',
                'destinationDepot:id,name,code,region,location',
                'creator:id,name',
                'loading',
            ])
            ->withCount('orders');

        $search = trim((string) ($filters['q'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $destination = trim((string) ($filters['destination'] ?? ''));
        $type = trim((string) ($filters['type'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $builder->where('number', 'like', '%' . $search . '%')
                    ->orWhere('destination_name', 'like', '%' . $search . '%')
                    ->orWhereHas('loading', function (Builder $loading) use ($search) {
                        $loading->where('number', 'like', '%' . $search . '%')
                            ->orWhere('driver_name', 'like', '%' . $search . '%')
                            ->orWhere('truck_registration', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($status !== '' && array_key_exists($status, self::MANIFEST_STATUSES)) {
            $query->where('status', $status);
        }

        if ($destination !== '') {
            $query->where('destination_name', $destination);
        }

        if ($type !== '' && array_key_exists($type, self::MANIFEST_TYPES)) {
            $query->where('manifest_type', $type);
        }

        $manifests = $query
            ->latest('manifest_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $manifests->getCollection()->each(function (TransferManifest $manifest) {
            $this->normalizeManifestRoute($manifest);
        });

        $statsQuery = $this->visibleManifestQuery($context);

        $selectedOriginDepot = $context['selectedDepot'] ?: $context['hubDepot'];
        $originDepotRoutingMap = $context['depotOptions']
            ->mapWithKeys(function (Depot $depot) {
                $city = $this->depotCityLabel($depot);
                return [
                    (string) $depot->id => [
                        'id'          => (int) $depot->id,
                        'label'       => $depot->displayLabel(),
                        'route_city'  => $city,
                        'is_hub'      => strtolower($city) === strtolower(self::HUB_CITY),
                        'destinations'=> $this->destinationsForOriginDepot($depot, 'delivery'),
                    ],
                ];
            })
            ->all();

        return array_merge($context, [
            'manifests' => $manifests,
            'manifestStats' => [
                'total_parcels' => (int) (clone $statsQuery)->sum('total_parcels'),
                'in_progress' => (int) (clone $statsQuery)->whereIn('status', ['in_scan', 'in_transit'])->sum('total_parcels'),
                'delivered' => (int) TransferLoading::query()
                    ->when(!$context['isAdmin'], function (Builder $builder) use ($context) {
                        $builder->where(function (Builder $scope) use ($context) {
                            $scope->whereIn('source_depot_id', $context['accessibleDepotIds'])
                                ->orWhereIn('destination_depot_id', $context['accessibleDepotIds']);
                        });
                    })
                    ->where('status', 'arrived')
                    ->sum('total_unloaded'),
                'returns' => (int) (clone $statsQuery)->where('manifest_type', 'return')->sum('total_parcels'),
            ],
            'filters' => [
                'depot_id' => $context['selectedDepot']?->id,
                'q' => $search,
                'status' => $status,
                'destination' => $destination,
                'type' => $type,
            ],
            'manifestStatusOptions' => self::MANIFEST_STATUSES,
            'manifestTypeOptions' => self::MANIFEST_TYPES,
            'destinationOptions' => $this->destinationOptions(),
            'destinationOptionsForOrigin' => $this->destinationsForOriginDepot(
                $selectedOriginDepot,
                'delivery'
            ),
            'manifestCandidates' => $this->manifestCandidateRows($context),
            'originDepotRoutingMap' => $originDepotRoutingMap,
            'selectedOriginLabel' => $selectedOriginDepot?->displayLabel() ?: ($selectedOriginDepot?->name ?: self::HUB_CITY),
            'selectedOriginRouteCity' => $this->depotCityLabel($selectedOriginDepot),
            'isFromHub' => strtolower($this->depotCityLabel($selectedOriginDepot)) === strtolower(self::HUB_CITY),
            'hubCity' => self::HUB_CITY,
        ]);
    }

    public function createManifest(User $user, array $payload): TransferManifest
    {
        $context = $this->contextFor($user, isset($payload['depot_id']) ? (int) $payload['depot_id'] : null);
        $originDepot = $this->resolveOriginDepot($context, isset($payload['origin_depot_id']) ? (int) $payload['origin_depot_id'] : null);
        $manifestType = (string) ($payload['manifest_type'] ?? 'delivery');

        // Destination finale choisie par l'utilisateur (ex: Nabeul)
        $selectedDestination = $manifestType === 'return'
            ? self::HUB_CITY
            : trim((string) ($payload['destination_name'] ?? ''));

        if ($selectedDestination === '') {
            throw new RuntimeException('La destination du manifeste est obligatoire.');
        }

        // --- LOGIQUE HUB SOUSSE ---
        // Regle : tout colis passe par Sousse sauf si l'origine OU la destination EST Sousse
        // On utilise depotCityLabel() (base sur displayLabel) et non depotRoutingCity()
        // (qui peut retourner "Sousse" si le champ `region` du depot est mal renseigne)
        $originCity = $this->depotCityLabel($originDepot);
        $originNorm = $this->normalize($originCity);
        $destNorm = $this->normalize($selectedDestination);
        $hubNorm = $this->normalize(self::HUB_CITY);

        $isReturn = $manifestType === 'return';
        $isDirectRoute = $originNorm === $hubNorm || $destNorm === $hubNorm || $isReturn;

        if ($isDirectRoute) {
            // Trajet direct : SfaxSousse, SousseNabeul, ou Retour vers Sousse
            $actualDestination = $selectedDestination;
            $finalDestination = null;
            $viaHub = false;
            $legNumber = 1;
        } else {
            // Trajet indirect : SfaxNabeul devient SfaxSousse (Leg 1) + SousseNabeul (Leg 2)
            // Ce manifeste = Leg 1 : Sfax  Sousse
            $actualDestination = self::HUB_CITY; // le camion va a Sousse en premier
            $finalDestination = $selectedDestination; // la vraie destination finale (Nabeul)
            $viaHub = true;
            $legNumber = 1;
        }

        // Nombre de colis eligibles (base sur la destination finale du colis)
        $targetParcels = $this->eligibleOrdersForManifest($manifestType, $selectedDestination, $originDepot)->count();
        // Pour un trajet via hub, le depot de destination immediate est le hub (Sousse)
        $destinationDepot = $this->findDepotForDestination($actualDestination);

        $bagsCount = max(1, min(10, (int) ($payload['bags_count'] ?? 1)));

        return TransferManifest::query()->create([
            'number' => $this->nextNumber('MNF', TransferManifest::class),
            'manifest_type' => $manifestType,
            'origin_depot_id' => $originDepot?->id,
            'destination_depot_id' => $destinationDepot?->id,
            'destination_name' => $actualDestination,       // prochaine etape reelle du camion
            'final_destination_name' => $finalDestination,  // destination finale du colis
            'via_hub' => $viaHub,
            'leg_number' => $legNumber,
            'status' => 'planned',
            'manifest_date' => $payload['manifest_date'] ?? now()->toDateString(),
            'target_parcels' => $targetParcels,
            'total_parcels' => 0,
            'bags_count' => $bagsCount,
            'created_by' => $user->id,
        ]);
    }

    public function sessionsPageData(User $user, array $filters = []): array
    {
        $context = $this->contextFor($user, isset($filters['depot_id']) ? (int) $filters['depot_id'] : null);
        $sessions = $this->visibleSessionQuery($context)
            ->with([
                'manifest:id,number,manifest_type,destination_name,status,total_parcels,target_parcels',
                'originDepot:id,name,code',
                'destinationDepot:id,name,code',
            ])
            ->latest('opened_at')
            ->latest('id')
            ->paginate(8)
            ->withQueryString();

        $selectedSession = null;
        $selectedSessionId = isset($filters['session_id']) ? (int) $filters['session_id'] : 0;
        if ($selectedSessionId > 0) {
            $selectedSession = $this->resolveSessionForContext($context, $selectedSessionId);
        } else {
            $selectedSession = $this->visibleSessionQuery($context)
                ->with([
                    'manifest:id,number,manifest_type,destination_name,status,total_parcels,target_parcels',
                    'events.order:id,client_name,city',
                ])
                ->where('status', 'open')
                ->latest('opened_at')
                ->first();
        }

        if ($selectedSession instanceof TransferScanSession) {
            if ($selectedSession->relationLoaded('manifest') && $selectedSession->manifest instanceof TransferManifest) {
                $this->normalizeManifestRoute($selectedSession->manifest);
                $this->normalizeSessionRoute($selectedSession, $selectedSession->manifest);
                $selectedSession->refresh();
            }

            $selectedSession->loadMissing([
                'manifest:id,number,manifest_type,destination_name,status,total_parcels,target_parcels',
                'events' => fn ($query) => $query->with('order:id,client_name,city')->limit(12),
            ]);
        }

        return array_merge($context, [
            'sessions' => $sessions,
            'selectedSession' => $selectedSession,
            'openManifestOptions' => $this->openManifestOptions($context),
            'scanResultOptions' => ['ok' => 'OK', 'error' => 'Erreur'],
        ]);
    }

    public function openSession(User $user, array $payload): TransferScanSession
    {
        $context = $this->contextFor($user, isset($payload['depot_id']) ? (int) $payload['depot_id'] : null);
        $manifest = $this->resolveManifestForContext($context, (int) $payload['manifest_id']);
        $this->normalizeManifestRoute($manifest);
        $manifest->refresh();

        if ($manifest->scanSessions()->where('status', 'open')->exists()) {
            throw new RuntimeException('Une session scan est deja ouverte pour ce manifeste.');
        }

        if (!in_array((string) $manifest->status, ['planned', 'in_scan'], true)) {
            throw new RuntimeException('Ce manifeste ne peut plus ouvrir de session scan.');
        }

        $manifest->update(['status' => 'in_scan']);

        return TransferScanSession::query()->create([
            'number' => $this->nextNumber('SCN', TransferScanSession::class),
            'transfer_manifest_id' => $manifest->id,
            'origin_depot_id' => $manifest->origin_depot_id,
            'destination_depot_id' => $manifest->destination_depot_id,
            'destination_name' => $manifest->destination_name,
            'status' => 'open',
            'target_parcels' => max((int) $manifest->target_parcels, (int) $manifest->total_parcels),
            'scanned_parcels' => 0,
            'error_count' => 0,
            'opened_by' => $user->id,
            'opened_at' => now(),
        ]);
    }

    public function scanIntoSession(User $user, int $sessionId, string $scannedValue): array
    {
        $context = $this->contextFor($user, null);
        $session = $this->resolveSessionForContext($context, $sessionId);

        if ($session->status !== 'open') {
            throw new RuntimeException('Cette session scan est deja cloturee.');
        }

        $session->loadMissing('manifest.originDepot', 'manifest.destinationDepot');
        $manifest = $session->manifest;
        $this->normalizeManifestRoute($manifest);
        $this->normalizeSessionRoute($session, $manifest);
        $manifest->refresh();
        $session->refresh();
        $value = trim($scannedValue);

        if ($value === '') {
            throw new RuntimeException('Le code scanne est obligatoire.');
        }

        return DB::transaction(function () use ($user, $session, $manifest, $value) {
            // Detecter si quelqu'un a scanne le QR du manifeste par erreur
            if (preg_match('/^#?MNF-\d+$/i', $value)) {
                return [
                    'ok' => false,
                    'message' => " Code manifeste  {$value}  scanne dans la zone colis. Scannez le code-barres du colis, pas celui du lot.",
                ];
            }

            $order = $this->findOrderFromScan($value);

            if (!$order instanceof Order) {
                $decoded = $this->decodeAzertyForScan($value);
                $hint = ($decoded !== $value) ? " (decode AZERTY : {$decoded})" : '';
                $event = $this->createScanError($session, $manifest, null, $value, 'Commande introuvable.', null, $user);
                $this->incrementSessionError($session);

                return [
                    'ok' => false,
                    'message' => "Commande introuvable pour ce scan{$hint}. Verifiez le code ou le layout clavier.",
                    'event_id' => $event->id,
                ];
            }

            $actualDestination = $this->actualDestinationForManifest($order, $manifest);
            $isInvalidReturnStatus = $manifest->manifest_type === 'return' && !$this->isReturnOrder($order);

            if (!$this->orderMatchesManifest($order, $manifest)) {
                $event = $this->createScanError(
                    $session,
                    $manifest,
                    $order,
                    $value,
                    'Destination incompatible avec le lot ouvert.',
                    $actualDestination,
                    $user
                );

                $this->createOrUpdateDiscrepancy([
                    'order_id' => $order->id,
                    'transfer_manifest_id' => $manifest->id,
                    'transfer_scan_session_id' => $session->id,
                    'transfer_scan_event_id' => $event->id,
                    'discrepancy_type' => 'wrong_lot',
                    'voyage_number' => $manifest->number,
                    'driver_name' => null,
                    'last_position' => $this->displayDepotLabel($manifest->originDepot) ?: self::HUB_CITY,
                    'investigation_status' => 'investigating',
                    'notes' => $isInvalidReturnStatus
                        ? 'Scan bloque: commande hors circuit retour vers Sousse.'
                        : 'Scan bloque: destination reelle ' . ($actualDestination ?: 'indeterminee'),
                    'detected_at' => now(),
                ]);

                $this->recordHistory(
                    $order,
                    'transfer_wrong_lot_blocked',
                    'Scan transfert refuse',
                    $isInvalidReturnStatus
                        ? sprintf(
                            'La commande a ete refusee dans le lot retour %s car elle n est pas en statut retour.',
                            $manifest->number
                        )
                        : sprintf(
                            'La commande a ete refusee dans le lot %s car sa destination reelle est %s.',
                            $manifest->number,
                            $actualDestination ?: 'indeterminee'
                        )
                );

                $this->incrementSessionError($session);

                // Destination reellement attendue par ce lot
                $expectedDest = ($manifest->via_hub && $manifest->final_destination_name)
                    ? $manifest->final_destination_name
                    : $manifest->destination_name;

                return [
                    'ok' => false,
                    'message' => $isInvalidReturnStatus
                        ? sprintf(
                            'Commande %s n est pas en retour. Un lot retour accepte seulement des colis retour vers %s.',
                            $this->displayOrderId($order),
                            self::HUB_CITY
                        )
                        : sprintf(
                            'Commande %s est pour %s  ce lot (%s) est pour %s. Verifiez que vous scannez dans le bon lot.',
                            $this->displayOrderId($order),
                            $actualDestination ?: 'destination inconnue',
                            $manifest->number,
                            $expectedDest
                        ),
                    'event_id' => $event->id,
                ];
            }

            $duplicateInOtherManifest = $order->transferManifests()
                ->where('transfer_manifests.id', '!=', $manifest->id)
                ->whereIn('transfer_manifests.status', self::MANIFEST_ACTIVE_STATUSES)
                ->exists();

            if ($duplicateInOtherManifest) {
                $event = $this->createScanError(
                    $session,
                    $manifest,
                    $order,
                    $value,
                    'Commande deja engagee dans un autre lot actif.',
                    $actualDestination,
                    $user
                );
                $this->incrementSessionError($session);

                return [
                    'ok' => false,
                    'message' => 'Cette commande est deja presente dans un autre lot actif.',
                    'event_id' => $event->id,
                ];
            }

            $existingPivot = $manifest->orders()
                ->where('orders.id', $order->id)
                ->first();

            if ($existingPivot && $existingPivot->pivot?->scanned_at) {
                $event = $this->createScanError(
                    $session,
                    $manifest,
                    $order,
                    $value,
                    'Commande deja scannee dans ce lot.',
                    $actualDestination,
                    $user
                );
                $this->incrementSessionError($session);

                return [
                    'ok' => false,
                    'message' => 'Cette commande a deja ete scannee dans ce lot.',
                    'event_id' => $event->id,
                ];
            }

            if ($existingPivot) {
                $manifest->orders()->updateExistingPivot($order->id, [
                    'added_by' => $existingPivot->pivot?->added_by ?: $user->id,
                    'scanned_by' => $user->id,
                    'scanned_at' => now(),
                    'status' => 'scanned',
                    'updated_at' => now(),
                ]);
            } else {
                $manifest->orders()->attach($order->id, [
                    'added_by' => $user->id,
                    'scanned_by' => $user->id,
                    'scanned_at' => now(),
                    'status' => 'scanned',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $event = TransferScanEvent::query()->create([
                'transfer_scan_session_id' => $session->id,
                'transfer_manifest_id' => $manifest->id,
                'order_id' => $order->id,
                'scanned_value' => $value,
                'result' => 'ok',
                'error_reason' => null,
                'actual_destination' => $actualDestination,
                'scanned_by' => $user->id,
                'scanned_at' => now(),
            ]);

            $manifest->forceFill([
                'total_parcels' => (int) $manifest->orders()->count(),
                'status' => 'in_scan',
            ])->save();

            $session->forceFill([
                'scanned_parcels' => (int) $manifest->orders()->count(),
                'target_parcels' => max((int) $session->target_parcels, (int) $manifest->target_parcels, (int) $manifest->total_parcels),
            ])->save();

            $oldDepot = (string) $order->current_depot;
            $oldStatus = (string) $order->order_status;
            $newDepot = $this->displayDepotLabel($manifest->originDepot) ?: self::HUB_CITY;
            $newStatus = $manifest->manifest_type === 'return' ? 'Inter-retour' : 'Inter-depot';

            $order->forceFill([
                'current_depot' => $newDepot,
                'order_status' => $newStatus,
            ])->save();

            $changes = [];
            if ($oldDepot !== $newDepot) {
                $changes[] = ['label' => 'Depot', 'old' => $oldDepot, 'new' => $newDepot];
            }
            if ($oldStatus !== $newStatus) {
                $changes[] = ['label' => 'Statut', 'old' => $oldStatus, 'new' => $newStatus];
            }

            $this->recordHistory(
                $order,
                'transfer_scanned',
                'Scanne dans un lot transfert',
                sprintf(
                    'Commande scannee dans le manifeste %s vers %s.',
                    $manifest->number,
                    $manifest->destination_name
                ),
                $changes
            );

            return [
                'ok' => true,
                'message' => sprintf(
                    'Commande %s ajoutee au lot %s.',
                    $this->displayOrderId($order),
                    $manifest->number
                ),
                'event_id' => $event->id,
            ];
        });
    }

    public function closeSession(User $user, int $sessionId): void
{
    $context = $this->contextFor($user, null);
    $session = $this->resolveSessionForContext($context, $sessionId);

    if ($session->status !== 'open') {
        return;
    }

    $session->loadMissing('manifest');
    $manifest = $session->manifest;

    DB::transaction(function () use ($user, $session, $manifest) {
        $ordersCount = (int) $manifest->orders()->count();

        $session->forceFill([
            'status' => 'closed',
            'closed_by' => $user->id,
            'closed_at' => now(),
            'scanned_parcels' => $ordersCount,
        ])->save();

        // Apres cloture de session scan colis, le manifeste devient pret pour le chargement camion.
        $manifest->forceFill([
            'status' => 'closed',
            'total_parcels' => $ordersCount,
            'closed_by' => $user->id,
            'closed_at' => now(),
        ])->save();
    });
}

    public function loadingsPageData(User $user, array $filters = []): array
    {
        $context = $this->contextFor($user, isset($filters['depot_id']) ? (int) $filters['depot_id'] : null);
        $preselectedManifestId = isset($filters['manifest_id']) ? (int) $filters['manifest_id'] : null;
        $selectedOriginDepot = $context['selectedDepot'] ?: $context['hubDepot'];

        $loadings = $this->visibleLoadingQuery($context)
            ->with([
                'manifests:id,number,manifest_type,destination_name,final_destination_name,via_hub,hub_unload_status,status,total_parcels',
                'sourceDepot:id,name,code',
                'destinationDepot:id,name,code',
            ])
            ->withCount('manifests')
            ->latest('departure_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        // Leg 1: manifestes scannes et clotures, pas encore charges en leg 1.
        $availableManifests = $this->visibleManifestQuery($context)
            ->with(['originDepot:id,name,code', 'destinationDepot:id,name,code'])
            ->withCount('orders')
            ->where('total_parcels', '>', 0)
            ->where('status', 'closed')
            ->whereDoesntHave('loadingBons', fn (Builder $q) => $q->where('transfer_loading_manifest.leg', 1))
            ->orderBy('destination_name')
            ->orderBy('number')
            ->get();

        // Leg 2: seulement les manifestes via hub deja decharges a Sousse.
        $availableManifestsLeg2 = $this->visibleManifestQuery($context)
            ->with(['originDepot:id,name,code', 'destinationDepot:id,name,code'])
            ->withCount('orders')
            ->where('via_hub', true)
            ->where('hub_unload_status', 'hub_arrived')
            ->whereDoesntHave('loadingBons', fn (Builder $q) => $q->where('transfer_loading_manifest.leg', 2))
            ->orderBy('final_destination_name')
            ->orderBy('number')
            ->get();

        $availableDrivers = User::query()
            ->whereIn('role', ['driver', 'livreur', 'livreur_prive'])
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        return array_merge($context, [
            'loadings' => $loadings,
            'availableManifests' => $availableManifests,
            'availableManifestsLeg2' => $availableManifestsLeg2,
            'loadingStatusOptions' => self::LOADING_STATUSES,
            'availableDrivers' => $availableDrivers,
            'preselectedManifestId' => $preselectedManifestId,
            'destinationOptions' => $this->destinationsForOriginDepot($selectedOriginDepot, 'delivery'),
            'destinationOptionsForOrigin' => $this->destinationsForOriginDepot($selectedOriginDepot, 'delivery'),
        ]);
    }

    public function createLoading(User $user, array $payload): TransferLoading
    {
        $context = $this->contextFor($user, isset($payload['depot_id']) ? (int) $payload['depot_id'] : null);

        $destinationName = trim((string) ($payload['destination_name'] ?? ''));
        if ($destinationName === '') {
            throw new RuntimeException('La destination du camion est obligatoire.');
        }

        $sourceDepot = $this->resolveOriginDepot($context, isset($payload['source_depot_id']) ? (int) $payload['source_depot_id'] : null);
        $sourceCity = $this->depotCityLabel($sourceDepot);
        $sourceIsHub = $this->normalize($sourceCity) === $this->normalize(self::HUB_CITY);
        $destIsHub = $this->normalize($destinationName) === $this->normalize(self::HUB_CITY);

        if ($sourceIsHub && $destIsHub) {
            throw new RuntimeException('Trajet invalide: source Sousse et destination Sousse.');
        }

        // Regle simple:
        // - camion vers Sousse = leg 1
        // - camion depuis Sousse vers ville finale = leg 2
        // - trajet direct sans escale = leg 1
        $legNumber = ($sourceIsHub && ! $destIsHub) ? 2 : 1;
        if ((bool) ($payload['is_leg2'] ?? false)) {
            $legNumber = 2;
            $sourceDepot = $this->findDepotForDestination(self::HUB_CITY) ?: $sourceDepot;
        }

        // Si le trajet part d'un depot non-hub vers une destination finale non-hub,
        // le camion affiche la destination finale (ex: Sfax) mais sa destination immediate est Sousse.
        // Cela permet a Sousse de voir/decharger le CHG comme escale, puis de faire le leg 2.
        $finalDestinationDepot = $this->findDepotForDestination($destinationName);
        $hubDepot = $this->findDepotForDestination(self::HUB_CITY);
        $destinationDepot = (! $sourceIsHub && ! $destIsHub)
            ? ($hubDepot ?: $finalDestinationDepot)
            : $finalDestinationDepot;

        return DB::transaction(function () use ($user, $payload, $sourceDepot, $destinationDepot, $destinationName, $legNumber) {
            $driverName = trim((string) ($payload['driver_name'] ?? ''));
            if ($driverName === '' && ! empty($payload['driver_user_id'])) {
                $driverUser = User::find((int) $payload['driver_user_id']);
                $driverName = $driverUser?->name ?: '';
            }

            return TransferLoading::query()->create([
                'number' => $this->nextNumber('CHG', TransferLoading::class),
                'transfer_manifest_id' => null,
                'leg' => $legNumber,
                'source_depot_id' => $sourceDepot?->id,
                'destination_depot_id' => $destinationDepot?->id,
                'destination_name' => $destinationName,
                'driver_name' => $driverName,
                'driver_cin' => $this->nullableText((string) ($payload['driver_cin'] ?? '')),
                'truck_registration' => trim((string) ($payload['truck_registration'] ?? '')),
                'departure_date' => $payload['departure_date'] ?? now()->toDateString(),
                'status' => 'loading',
                'total_loaded' => 0,
                'total_unloaded' => 0,
                'created_by' => $user->id,
                'status_updated_by' => $user->id,
            ]);
        });
    }

    public function scanManifestIntoLoading(User $user, int $loadingId, string $scannedValue): array
    {
        $context = $this->contextFor($user, null);
        $loading = $this->resolveLoadingForContext($context, $loadingId);
        $loading->loadMissing('manifests', 'sourceDepot', 'destinationDepot');

        if ($loading->status !== 'loading') {
            throw new RuntimeException('Ce chargement n est plus ouvert.');
        }

        $manifest = $this->findManifestFromScan($scannedValue);
        if (! $manifest) {
            $clean = $this->cleanTransferScanCode($scannedValue);
            $label = $clean !== '' ? $clean : 'scanne';
            throw new RuntimeException("Manifeste {$label} introuvable. Scannez un code MNF valide.");
        }

        $this->normalizeManifestRoute($manifest);
        $manifest->refresh()->loadMissing('orders', 'originDepot', 'destinationDepot');

        $sourceIsHub = $this->normalize($this->depotCityLabel($loading->sourceDepot)) === $this->normalize(self::HUB_CITY);
        $destinationIsHub = $this->normalize((string) $loading->destination_name) === $this->normalize(self::HUB_CITY);
        $leg = ((int) $loading->leg === 2 || ($sourceIsHub && ! $destinationIsHub)) ? 2 : 1;

        if ((int) $loading->leg !== $leg) {
            $loading->forceFill(['leg' => $leg])->save();
        }

        // Controle destination intelligent :
        // - Leg 1 via hub : le manifeste a destination_name = Sousse mais le CHG peut etre cree vers la destination finale (ex: Sfax).
        // - Leg 2 : le CHG part de Sousse vers la destination finale.
        // - Trajet direct : destination_name reste la vraie destination.
        $expectedDestination = ($manifest->via_hub && $manifest->final_destination_name)
            ? (string) $manifest->final_destination_name
            : (string) $manifest->destination_name;

        if ($this->normalize($expectedDestination) !== $this->normalize((string) $loading->destination_name)) {
            throw new RuntimeException("Ce manifeste va vers {$expectedDestination}, mais ce camion est pour {$loading->destination_name}.");
        }

        if ($manifest->orders()->count() <= 0) {
            throw new RuntimeException("Le manifeste {$manifest->number} ne contient aucun colis. Scannez les colis avant chargement.");
        }

        if ($manifest->scanSessions()->where('status', 'open')->exists()) {
            throw new RuntimeException("Le manifeste {$manifest->number} a encore une session scan ouverte. Cloturez-la avant chargement.");
        }

        if ($leg === 1) {
            if ($manifest->status !== 'closed') {
                throw new RuntimeException("Le manifeste {$manifest->number} doit etre cloture apres scan colis avant chargement camion.");
            }
            if ($manifest->loadingBons()->wherePivot('leg', 1)->exists()) {
                throw new RuntimeException("Le manifeste {$manifest->number} est deja charge en leg 1.");
            }
        } else {
            if (! $sourceIsHub) {
                throw new RuntimeException('Un chargement leg 2 doit partir de Sousse.');
            }
            if (! $manifest->via_hub) {
                throw new RuntimeException("Le manifeste {$manifest->number} n est pas un manifeste via hub.");
            }
            // Auto-reparation pour les anciens CHG deja decharges avant la correction :
            // si le pivot leg 1 est deja en status unloaded, on marque le manifeste comme arrive hub.
            if ($manifest->hub_unload_status !== 'hub_arrived') {
                $alreadyUnloadedAtHub = $manifest->loadingBons()
                    ->wherePivot('leg', 1)
                    ->wherePivot('status', 'unloaded')
                    ->exists();

                if ($alreadyUnloadedAtHub) {
                    $manifest->forceFill([
                        'hub_unload_status' => 'hub_arrived',
                        'status' => 'closed',
                    ])->save();
                    $manifest->refresh();
                }
            }

            if ($manifest->hub_unload_status !== 'hub_arrived') {
                throw new RuntimeException("Le manifeste {$manifest->number} n est pas encore decharge a Sousse. Faites d abord le dechargement leg 1.");
            }
            if ($manifest->loadingBons()->wherePivot('leg', 2)->exists()) {
                throw new RuntimeException("Le manifeste {$manifest->number} est deja charge en leg 2.");
            }
        }

        if ($loading->manifests()->whereKey($manifest->id)->exists()) {
            throw new RuntimeException("Le manifeste {$manifest->number} est deja dans ce camion.");
        }

        return DB::transaction(function () use ($user, $loading, $manifest, $leg) {
            $loading->manifests()->attach($manifest->id, [
                'status' => 'loaded',
                'leg' => $leg,
                'loaded_by' => $user->id,
                'loaded_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $manifest->forceFill([
                'status' => 'in_transit',
                'hub_unload_status' => $leg === 2 ? 'leg2_transit' : $manifest->hub_unload_status,
            ])->save();

            $loading->forceFill([
                'leg' => $leg,
                'total_loaded' => (int) $loading->manifests()->count(),
            ])->save();

            foreach ($manifest->orders as $order) {
                $oldStatus = (string) $order->order_status;
                $newStatus = $manifest->manifest_type === 'return' ? 'Inter-retour' : 'Inter-depot';
                $order->forceFill(['order_status' => $newStatus])->save();

                $this->recordHistory(
                    $order,
                    $leg === 2 ? 'transfer_manifest_leg2_loaded' : 'transfer_manifest_loaded',
                    $leg === 2 ? 'Manifeste charge leg 2' : 'Manifeste charge camion',
                    sprintf('Manifeste %s scanne dans le camion %s vers %s.', $manifest->number, $loading->number, $loading->destination_name),
                    $oldStatus !== $newStatus ? [['label' => 'Statut', 'old' => $oldStatus, 'new' => $newStatus]] : []
                );
            }

            return [
                'ok' => true,
                'message' => "Manifeste {$manifest->number} charge dans {$loading->number}.",
                'manifest_id' => $manifest->id,
            ];
        });
    }

    public function closeLoading(User $user, int $loadingId): TransferLoading
    {
        $context = $this->contextFor($user, null);
        $loading = $this->resolveLoadingForContext($context, $loadingId);
        $loading->loadMissing('manifests');

        if ($loading->status !== 'loading') {
            throw new RuntimeException('Ce chargement est deja cloture ou arrive.');
        }

        $manifestCount = (int) $loading->manifests()->count();
        if ($manifestCount <= 0) {
            throw new RuntimeException('Impossible de cloturer: aucun manifeste n est charge dans ce camion.');
        }

        $loading->forceFill([
            'status' => 'en_route',
            'departed_at' => $loading->departed_at ?: now(),
            'status_updated_by' => $user->id,
            'total_loaded' => $manifestCount,
        ])->save();

        return $loading->refresh();
    }

    public function updateLoadingStatus(User $user, int $loadingId, string $status): void
    {
        $context = $this->contextFor($user, null);
        $loading = $this->resolveLoadingForContext($context, $loadingId);

        if (! array_key_exists($status, self::LOADING_STATUSES)) {
            throw new RuntimeException('Statut chargement invalide.');
        }

        $updates = ['status' => $status, 'status_updated_by' => $user->id];
        if ($status === 'en_route' && $loading->departed_at === null) {
            $updates['departed_at'] = now();
        }
        if ($status === 'arrived' && $loading->arrived_at === null) {
            $updates['arrived_at'] = now();
        }
        $loading->forceFill($updates)->save();
    }

    public function unloadingPageData(User $user, array $filters = []): array
    {
        $context = $this->contextFor($user, isset($filters['depot_id']) ? (int) $filters['depot_id'] : null);
        $selectedLoading = null;
        $selectedLoadingId = isset($filters['loading_id']) ? (int) $filters['loading_id'] : 0;

        if ($selectedLoadingId > 0) {
            $selectedLoading = $this->resolveLoadingForContext($context, $selectedLoadingId);
        }

        if ($selectedLoading instanceof TransferLoading) {
            $selectedLoading->loadMissing([
                'manifests:id,number,manifest_type,destination_name,final_destination_name,via_hub,hub_unload_status,status,total_parcels,origin_depot_id,destination_depot_id',
                'manifests.originDepot:id,name,code',
                'manifests.destinationDepot:id,name,code',
                'sourceDepot:id,name,code',
                'destinationDepot:id,name,code',
                'unloadEvents' => fn ($query) => $query->with('manifest:id,number,destination_name,final_destination_name')->limit(12),
            ]);
        }

        return array_merge($context, [
            'loadings' => $this->visibleLoadingQuery($context)
                ->with(['manifests:id,number', 'sourceDepot:id,name,code', 'destinationDepot:id,name,code'])
                ->withCount('manifests')
                ->latest('departure_date')
                ->latest('id')
                ->paginate(8)
                ->withQueryString(),
            'selectedLoading'              => $selectedLoading,
            'selectedLoadingMetrics'       => $selectedLoading ? $this->loadingMetrics($selectedLoading) : null,
            'selectedLoadingMissingOrders' => collect(),
            'selectedLoadingIsHubEscale'   => $selectedLoading ? $this->isHubLeg1($selectedLoading) : false,
            'selectedLoadingHasLeg2'       => false,
        ]);
    }

    public function scanUnload(User $user, int $loadingId, string $scannedValue): array
    {
        $context = $this->contextFor($user, null);
        $loading = $this->resolveLoadingForContext($context, $loadingId);
        $loading->loadMissing('manifests', 'sourceDepot', 'destinationDepot');

        $manifest = $this->findManifestFromScan($scannedValue);
        if (!$manifest) {
            TransferUnloadEvent::query()->create([
                'transfer_loading_id' => $loading->id,
                'transfer_manifest_id' => null,
                'order_id' => null,
                'scanned_value' => trim($scannedValue),
                'result' => 'error',
                'note' => 'Manifeste introuvable.',
                'scanned_by' => $user->id,
                'scanned_at' => now(),
            ]);
            return ['ok' => false, 'message' => 'Manifeste introuvable. Scannez le QR/code-barres MNF.'];
        }

        $attached = $loading->manifests()->where('transfer_manifests.id', $manifest->id)->first();
        if (!$attached) {
            TransferUnloadEvent::query()->create([
                'transfer_loading_id' => $loading->id,
                'transfer_manifest_id' => $manifest->id,
                'order_id' => null,
                'scanned_value' => trim($scannedValue),
                'result' => 'error',
                'note' => 'Manifeste absent du camion.',
                'scanned_by' => $user->id,
                'scanned_at' => now(),
            ]);
            return ['ok' => false, 'message' => "Le manifeste {$manifest->number} ne fait pas partie de ce camion."];
        }

        if ((string) ($attached->pivot?->status ?? 'loaded') === 'unloaded') {
            return ['ok' => false, 'message' => "Le manifeste {$manifest->number} est deja decharge."];
        }

        return DB::transaction(function () use ($user, $loading, $manifest) {
            $loading->manifests()->updateExistingPivot($manifest->id, [
                'status' => 'unloaded',
                'unloaded_by' => $user->id,
                'unloaded_at' => now(),
                'updated_at' => now(),
            ]);

            TransferUnloadEvent::query()->create([
                'transfer_loading_id' => $loading->id,
                'transfer_manifest_id' => $manifest->id,
                'order_id' => null,
                'scanned_value' => $manifest->number,
                'result' => 'ok',
                'note' => 'Manifeste decharge.',
                'scanned_by' => $user->id,
                'scanned_at' => now(),
            ]);

            $loading->forceFill([
                'total_unloaded' => (int) $loading->manifests()->wherePivot('status', 'unloaded')->count(),
            ])->save();

            return [
                'ok' => true,
                'message' => "Manifeste {$manifest->number} decharge avec succes.",
                'manifest_id' => $manifest->id,
            ];
        });
    }

    public function finalizeUnloading(User $user, int $loadingId): array
    {
        $context = $this->contextFor($user, null);
        $loading = $this->resolveLoadingForContext($context, $loadingId);
        $loading->loadMissing(['manifests.orders', 'sourceDepot', 'destinationDepot']);
        $isHubEscale = $this->isHubLeg1($loading);

        return DB::transaction(function () use ($user, $loading, $isHubEscale) {
            $loaded = (int) $loading->manifests()->count();
            $unloaded = (int) $loading->manifests()->wherePivot('status', 'unloaded')->count();
            $missing = max(0, $loaded - $unloaded);

            foreach ($loading->manifests as $manifest) {
                $pivotStatus = (string) ($manifest->pivot?->status ?? 'loaded');
                if ($pivotStatus !== 'unloaded') {
                    $this->createOrUpdateDiscrepancy([
                        'order_id' => null,
                        'transfer_manifest_id' => $manifest->id,
                        'transfer_loading_id' => $loading->id,
                        'discrepancy_type' => 'missing',
                        'voyage_number' => $loading->number,
                        'driver_name' => $loading->driver_name,
                        'last_position' => $this->displayDepotLabel($loading->sourceDepot) ?: self::HUB_CITY,
                        'investigation_status' => 'investigating',
                        'notes' => 'Manifeste non scanne au dechargement camion.',
                        'detected_at' => now(),
                    ]);
                    continue;
                }

                // Si le manifeste passe par Sousse et ce dechargement est le leg 1,
                // il doit devenir disponible pour le chargement leg 2 depuis Sousse.
                // Ne pas dependre seulement de isHubEscale, car le CHG peut afficher
                // la destination finale (ex: Bizerte -> Sfax) tout en arrivant en escale a Sousse.
                if ((bool) $manifest->via_hub && (int) $loading->leg === 1) {
                    $manifest->forceFill([
                        'hub_unload_status' => 'hub_arrived',
                        'status' => 'closed',
                        'closed_by' => $user->id,
                        'closed_at' => now(),
                    ])->save();
                } else {
                    $manifest->forceFill([
                        'status' => 'closed',
                        'closed_by' => $user->id,
                        'closed_at' => now(),
                    ])->save();
                }

                foreach ($manifest->orders as $order) {
                    $destinationLabel = $this->displayDepotLabel($loading->destinationDepot) ?: $loading->destination_name;
                    $arrivalStatus = $isHubEscale ? 'Inter-depot' : $this->arrivalStatusForLoading($loading);
                    $changes = $this->syncOrderAtUnloadDestination($order, $destinationLabel, $arrivalStatus);
                    $this->recordHistory(
                        $order,
                        $isHubEscale ? 'transfer_manifest_hub_unloaded' : 'transfer_manifest_final_unloaded',
                        $isHubEscale ? 'Manifeste decharge a Sousse' : 'Manifeste decharge destination finale',
                        sprintf('Manifeste %s decharge du camion %s a %s.', $manifest->number, $loading->number, $loading->destination_name),
                        $changes
                    );
                }
            }

            $loading->forceFill([
                'status' => 'arrived',
                'arrived_at' => $loading->arrived_at ?: now(),
                'closed_at' => now(),
                'total_loaded' => $loaded,
                'total_unloaded' => $unloaded,
                'status_updated_by' => $user->id,
            ])->save();

            return [
                'loaded' => $loaded,
                'unloaded' => $unloaded,
                'missing' => $missing,
                'is_hub_escale' => $isHubEscale,
                'final_destination' => null,
            ];
        });
    }

    

    

    public function traceabilityPageData(User $user, array $filters = []): array
    {
        $context = $this->contextFor($user, isset($filters['depot_id']) ? (int) $filters['depot_id'] : null);
        $search = trim((string) ($filters['q'] ?? ''));
        $order = null;

        if ($search !== '') {
            $order = $this->findVisibleOrderForTrace($context, $search);
        }

        return array_merge($context, [
            'search' => $search,
            'traceOrder' => $order ? $this->tracePayload($order) : null,
        ]);
    }

    public function discrepanciesPageData(User $user, array $filters = []): array
    {
        $context = $this->contextFor($user, isset($filters['depot_id']) ? (int) $filters['depot_id'] : null);
        $query = $this->visibleDiscrepancyQuery($context)
            ->with([
                'order:id,client_name,city,phone',
                'manifest:id,number,destination_name',
                'loading',
            ]);

        $status = trim((string) ($filters['status'] ?? ''));
        $type = trim((string) ($filters['type'] ?? ''));
        $search = trim((string) ($filters['q'] ?? ''));

        if ($status !== '' && array_key_exists($status, self::INVESTIGATION_STATUSES)) {
            $query->where('investigation_status', $status);
        }

        if ($type !== '' && array_key_exists($type, self::DISCREPANCY_TYPES)) {
            $query->where('discrepancy_type', $type);
        }

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $builder->where('voyage_number', 'like', '%' . $search . '%')
                    ->orWhere('driver_name', 'like', '%' . $search . '%')
                    ->orWhere('last_position', 'like', '%' . $search . '%')
                    ->orWhereHas('order', function (Builder $order) use ($search) {
                        $order->where('client_name', 'like', '%' . $search . '%')
                            ->orWhere('external_barcode', 'like', '%' . $search . '%')
                            ->orWhere('integration_barcode', 'like', '%' . $search . '%');

                        if (ctype_digit($search)) {
                            $order->orWhere('orders.id', (int) $search);
                        }
                    });
            });
        }

        $discrepancies = $query
            ->latest('detected_at')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $statsQuery = $this->visibleDiscrepancyQuery($context);

        return array_merge($context, [
            'discrepancies' => $discrepancies,
            'discrepancyStats' => [
                'missing' => (int) (clone $statsQuery)->where('discrepancy_type', 'missing')->count(),
                'scan_errors' => (int) (clone $statsQuery)->whereIn('discrepancy_type', ['wrong_lot', 'scan_error'])->count(),
                'found' => (int) (clone $statsQuery)->where('investigation_status', 'found')->count(),
                'investigating' => (int) (clone $statsQuery)->where('investigation_status', 'investigating')->count(),
            ],
            'discrepancyTypeOptions' => self::DISCREPANCY_TYPES,
            'investigationStatusOptions' => self::INVESTIGATION_STATUSES,
            'filters' => [
                'depot_id' => $context['selectedDepot']?->id,
                'status' => $status,
                'type' => $type,
                'q' => $search,
            ],
        ]);
    }

    public function updateDiscrepancyStatus(User $user, int $discrepancyId, string $status): void
    {
        $context = $this->contextFor($user, null);
        $discrepancy = $this->resolveDiscrepancyForContext($context, $discrepancyId);

        if (!array_key_exists($status, self::INVESTIGATION_STATUSES)) {
            throw new RuntimeException('Statut investigation invalide.');
        }

        $updates = [
            'investigation_status' => $status,
        ];

        if (in_array($status, ['corrected', 'found', 'closed'], true)) {
            $updates['resolved_at'] = now();
            $updates['resolved_by'] = $user->id;
        }

        $discrepancy->forceFill($updates)->save();

        if ($discrepancy->order) {
            $this->recordHistory(
                $discrepancy->order,
                'transfer_discrepancy_updated',
                'Suivi ecart transfert',
                sprintf(
                    'Le dossier ecart transfert est passe au statut %s.',
                    self::INVESTIGATION_STATUSES[$status] ?? $status
                )
            );
        }
    }

    public function historyPageData(User $user, array $filters = []): array
    {
        $context = $this->contextFor($user, isset($filters['depot_id']) ? (int) $filters['depot_id'] : null);
        $query = $this->visibleLoadingQuery($context)
            ->with([
                'manifest:id,number,manifest_type,destination_name',
                'sourceDepot:id,name,code',
                'destinationDepot:id,name,code',
            ]);

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $builder->where('number', 'like', '%' . $search . '%')
                    ->orWhere('driver_name', 'like', '%' . $search . '%')
                    ->orWhere('truck_registration', 'like', '%' . $search . '%')
                    ->orWhere('destination_name', 'like', '%' . $search . '%');
            });
        }

        return array_merge($context, [
            'voyages' => $query
                ->latest('departure_date')
                ->latest('id')
                ->paginate(12)
                ->withQueryString(),
            'filters' => [
                'depot_id' => $context['selectedDepot']?->id,
                'q' => $search,
            ],
            'loadingStatusOptions' => self::LOADING_STATUSES,
        ]);
    }

    public function runsheetTransferData(User $user, array $filters = []): array
    {
        $context = $this->contextFor($user, isset($filters['depot_id']) ? (int) $filters['depot_id'] : null);

        $query = $this->visibleLoadingQuery($context)
            ->with([
                'manifest:id,number,manifest_type,destination_name,total_parcels',
                'sourceDepot:id,name,code',
                'destinationDepot:id,name,code',
            ])
            ->where('status', 'arrived')
            ->latest('closed_at')
            ->latest('id');

        $runsheets = $query->paginate(15)->withQueryString();

        $runsheets->getCollection()->each(function (TransferLoading $loading) {
            $loading->missing_count = (int) TransferDiscrepancy::query()
                ->where('transfer_loading_id', $loading->id)
                ->where('discrepancy_type', 'missing')
                ->where('investigation_status', 'investigating')
                ->count();
            $loading->is_clean = $loading->missing_count === 0;
        });

        return array_merge($context, [
            'runsheets' => $runsheets,
            'loadingStatusOptions' => self::LOADING_STATUSES,
        ]);
    }

    /**
     * Corrige automatiquement un manifeste delivery qui aurait du etre via_hub
     * mais a ete cree avec les mauvaises valeurs (bug depotRoutingCity sur region).
     *
     * Exemple : MNF-004 BizerteSfax stocke comme dest='Sfax', via_hub=false
     *            devient dest='Sousse', final_dest='Sfax', via_hub=true
     */
    private function fixDeliveryViaHubIfNeeded(TransferManifest $manifest): void
    {
        $destNorm   = $this->normalize((string) $manifest->destination_name);
        $hubNorm    = $this->normalize(self::HUB_CITY);

        // Si destination_name est deja Sousse et final_destination_name rempli  OK
        if ($destNorm === $hubNorm && $manifest->final_destination_name !== null) {
            return;
        }

        // Recupere la ville reelle d'origine via depotCityLabel (fiable)
        $manifest->loadMissing('originDepot');
        $originCity = $this->depotCityLabel($manifest->originDepot);
        $originNorm = $this->normalize($originCity);

        // Si origin = Sousse OU destination = Sousse  trajet direct, rien a corriger
        if ($originNorm === $hubNorm || $destNorm === $hubNorm) {
            return;
        }

        // Ici, ni l'origine ni la destination n'est Sousse  DEVRAIT etre via_hub
        $hubDepot       = $this->findDepotForDestination(self::HUB_CITY);
        $finalDestName  = $manifest->final_destination_name ?: $manifest->destination_name;

        $updates = [
            'via_hub'               => true,
            'destination_name'      => self::HUB_CITY,
            'destination_depot_id'  => $hubDepot?->id,
            'final_destination_name'=> $finalDestName,
        ];

        $manifest->forceFill($updates)->save();

        // Corriger aussi les loadings Leg 1 associes (destination wrongly = finalDest)
        TransferLoading::query()
            ->where('transfer_manifest_id', $manifest->id)
            ->where('leg', 1)
            ->where('destination_name', '!=', self::HUB_CITY)
            ->update([
                'destination_name'     => self::HUB_CITY,
                'destination_depot_id' => $hubDepot?->id,
                'updated_at'           => now(),
            ]);
    }

    /** Expose pour les controleurs qui ont besoin du contexte sans passer par une methode PageData. */
    public function publicContextFor(User $user, ?int $requestedDepotId): array
    {
        return $this->contextFor($user, $requestedDepotId);
    }

    /**
     * Normalise et retourne un manifeste (auto-correction via_hub, etc.).
     * Expose pour le routeur universel du controleur.
     */
    public function prepareManifest(TransferManifest $manifest): TransferManifest
    {
        if ($manifest->manifest_type === 'delivery') {
            $this->fixDeliveryViaHubIfNeeded($manifest);
        }
        return $manifest->refresh()->load(['leg1Loading', 'leg2Loading', 'originDepot', 'destinationDepot']);
    }

    /**
     * Confirme la reception de TOUS les colis d'un chargement en une seule action.
     * Utilise quand le depot confirme l'integralite du lot sans scan individuel.
     */
    public function confirmAllUnloaded(User $user, int $loadingId): array
    {
        $context = $this->contextFor($user, null);
        $loading = $this->resolveLoadingForContext($context, $loadingId);
        $loading->loadMissing('manifests');

        $confirmed = 0;
        DB::transaction(function () use ($user, $loading, &$confirmed) {
            foreach ($loading->manifests as $manifest) {
                if ((string) ($manifest->pivot?->status ?? 'loaded') === 'unloaded') {
                    continue;
                }
                $loading->manifests()->updateExistingPivot($manifest->id, [
                    'status' => 'unloaded',
                    'unloaded_by' => $user->id,
                    'unloaded_at' => now(),
                    'updated_at' => now(),
                ]);
                TransferUnloadEvent::query()->create([
                    'transfer_loading_id' => $loading->id,
                    'transfer_manifest_id' => $manifest->id,
                    'order_id' => null,
                    'scanned_value' => $manifest->number,
                    'result' => 'ok',
                    'note' => 'Reception manifeste confirmee en lot.',
                    'scanned_by' => $user->id,
                    'scanned_at' => now(),
                ]);
                $confirmed++;
            }
            $loading->forceFill([
                'total_unloaded' => (int) $loading->manifests()->wherePivot('status', 'unloaded')->count(),
            ])->save();
        });

        return ['confirmed' => $confirmed, 'total' => $loading->manifests()->count()];
    }

    private function contextFor(User $user, ?int $requestedDepotId): array
    {
        $role = (string) $user->role;
        $isAdmin = $role === 'admin';
        $depotOptions = $this->accessibleDepotsFor($user);
        $selectedDepot = $this->resolveSelectedDepot($user, $depotOptions, $requestedDepotId);

        $layoutName = match ($role) {
            'chef_stock' => 'layouts.depot',
            'magasinier' => 'layouts.magasinier',
            default => 'layouts.admin',
        };

        return [
            'layoutName' => $layoutName,
            'isAdmin' => $isAdmin,
            'isShipper' => in_array($role, ['expediteur', 'shipper'], true),
            'currentUserId' => $user->id,
            'isDepotTransferViewer' => in_array($role, ['chef_stock', 'magasinier'], true),
            'selectedDepot' => $selectedDepot,
            'depotOptions' => $depotOptions,
            'accessibleDepotIds' => $depotOptions->pluck('id')->all(),
            'hubDepot' => $this->hubDepot($depotOptions),
        ];
    }

    private function accessibleDepotsFor(User $user): Collection
    {
        if (in_array((string) $user->role, ['admin', 'super_admin'], true)) {
            return Depot::query()
                ->active()
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get();
        }

        return Depot::query()
            ->active()
            ->where(function (Builder $builder) use ($user) {
                $builder->where('responsible_user_id', $user->id)
                    ->orWhereHas('drivers', fn (Builder $drivers) => $drivers->where('users.id', $user->id));
            })
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
    }

    private function resolveSelectedDepot(User $user, Collection $depots, ?int $requestedDepotId): ?Depot
    {
        if ((string) $user->role === 'admin') {
            return null;
        }

        if ($requestedDepotId && $depots->contains(fn (Depot $depot) => (int) $depot->id === $requestedDepotId)) {
            return $depots->firstWhere('id', $requestedDepotId);
        }

        return $depots->first();
    }

    private function hubDepot(?Collection $depots = null): ?Depot
    {
        $collection = $depots instanceof Collection ? $depots : Depot::query()->active()->get();

        return $collection->first(function (Depot $depot) {
            return str_contains($this->normalize($depot->name), $this->normalize(self::HUB_CITY))
                || str_contains($this->normalize((string) $depot->region), $this->normalize(self::HUB_CITY))
                || str_contains($this->normalize((string) $depot->location), $this->normalize(self::HUB_CITY));
        }) ?: $collection->sortByDesc(fn (Depot $depot) => (int) $depot->is_default)->first();
    }

    private function visibleManifestQuery(array $context): Builder
    {
        return TransferManifest::query()
            ->when(!$context['isAdmin'], function (Builder $builder) use ($context) {
                $builder->where(function (Builder $scope) use ($context) {
                    // Manifeste dont l'origine ou la destination immediate est ce depot
                    $scope->whereIn('origin_depot_id', $context['accessibleDepotIds'])
                        ->orWhereIn('destination_depot_id', $context['accessibleDepotIds']);

                    // Via_hub : si ce depot est destination finale (Leg 2)
                    // On l'expose via ses chargements (leg 2 : destination_depot_id = depot final)
                    $scope->orWhereHas('loadings', function (Builder $loadings) use ($context) {
                        $loadings->whereIn('source_depot_id', $context['accessibleDepotIds'])
                            ->orWhereIn('destination_depot_id', $context['accessibleDepotIds']);
                    });
                });
            });
    }

    private function visibleSessionQuery(array $context): Builder
    {
        return TransferScanSession::query()
            ->when(!$context['isAdmin'], function (Builder $builder) use ($context) {
                $builder->where(function (Builder $scope) use ($context) {
                    $scope->whereIn('origin_depot_id', $context['accessibleDepotIds'])
                        ->orWhereIn('destination_depot_id', $context['accessibleDepotIds']);
                });
            });
    }

    private function visibleLoadingQuery(array $context): Builder
    {
        return TransferLoading::query()
            ->when(!$context['isAdmin'], function (Builder $builder) use ($context) {
                $builder->where(function (Builder $scope) use ($context) {
                    $scope->whereIn('source_depot_id', $context['accessibleDepotIds'])
                        ->orWhereIn('destination_depot_id', $context['accessibleDepotIds'])

                        // Escale hub Sousse:
                        // Un CHG Bizerte -> Sfax garde destination_name = Sfax pour l'affichage,
                        // mais si un manifeste via_hub dedans a destination_name = Sousse,
                        // alors Sousse doit pouvoir voir et decharger ce CHG en leg 1.
                        ->orWhereHas('manifests', function (Builder $manifest) use ($context) {
                            $manifest->where('via_hub', true)
                                ->where('destination_name', self::HUB_CITY)
                                ->whereIn('destination_depot_id', $context['accessibleDepotIds']);
                        });
                });
            });
    }

    private function visibleDiscrepancyQuery(array $context): Builder
    {
        return TransferDiscrepancy::query()
            ->when(!$context['isAdmin'], function (Builder $builder) use ($context) {
                $builder->where(function (Builder $scope) use ($context) {
                    $scope->whereHas('loading', function (Builder $loading) use ($context) {
                        $loading->whereIn('source_depot_id', $context['accessibleDepotIds'])
                            ->orWhereIn('destination_depot_id', $context['accessibleDepotIds']);
                    })->orWhereHas('manifest', function (Builder $manifest) use ($context) {
                        $manifest->whereIn('origin_depot_id', $context['accessibleDepotIds'])
                            ->orWhereIn('destination_depot_id', $context['accessibleDepotIds']);
                    })->orWhereHas('scanSession', function (Builder $session) use ($context) {
                        $session->whereIn('origin_depot_id', $context['accessibleDepotIds'])
                            ->orWhereIn('destination_depot_id', $context['accessibleDepotIds']);
                    });
                });
            });
    }

    private function resolveManifestForContext(array $context, int $manifestId): TransferManifest
    {
        $manifest = $this->visibleManifestQuery($context)->find($manifestId);

        if (!$manifest instanceof TransferManifest) {
            throw new RuntimeException('Manifeste transfert introuvable.');
        }

        return $manifest;
    }

    private function resolveSessionForContext(array $context, int $sessionId): TransferScanSession
    {
        $session = $this->visibleSessionQuery($context)->find($sessionId);

        if (!$session instanceof TransferScanSession) {
            throw new RuntimeException('Session scan introuvable.');
        }

        return $session;
    }

    private function resolveLoadingForContext(array $context, int $loadingId): TransferLoading
    {
        $loading = $this->visibleLoadingQuery($context)->find($loadingId);

        if (!$loading instanceof TransferLoading) {
            throw new RuntimeException('Chargement camion introuvable.');
        }

        return $loading;
    }

    private function resolveDiscrepancyForContext(array $context, int $discrepancyId): TransferDiscrepancy
    {
        $discrepancy = $this->visibleDiscrepancyQuery($context)->find($discrepancyId);

        if (!$discrepancy instanceof TransferDiscrepancy) {
            throw new RuntimeException('Ecart transfert introuvable.');
        }

        return $discrepancy;
    }

    private function resolveOriginDepot(array $context, ?int $depotId): ?Depot
    {
        if ($depotId && in_array($depotId, $context['accessibleDepotIds'], true)) {
            return Depot::query()->find($depotId);
        }

        return $context['selectedDepot'] ?: $context['hubDepot'];
    }

    private function destinationOptions(): array
    {
        return self::HUB_DEPOT_CITIES;
    }

    /**
     * Extrait la ville du nom du depot directement depuis son displayLabel.
     * "IZO-1 - Bizerte"  "Bizerte"
     * "IZO-2 - Tunis"    "Tunis"
     * Evite depotRoutingCity() qui peut retourner le hub par erreur.
     */
    private function depotCityLabel(?Depot $depot): string
    {
        if (!$depot instanceof Depot) {
            return self::HUB_CITY;
        }

        // displayLabel() = "CODE - Ville" (ex: "IZO-1 - Bizerte")
        $label = $depot->displayLabel();
        $parts = explode(' - ', $label, 2);
        $city  = trim(end($parts));

        // Correspondance exacte d'abord
        foreach (self::HUB_DEPOT_CITIES as $hub) {
            if (strtolower($city) === strtolower($hub)) {
                return $hub;
            }
        }

        // Correspondance partielle (ex: "Bizerte Ville"  "Bizerte")
        foreach (self::HUB_DEPOT_CITIES as $hub) {
            if (str_contains(strtolower($city), strtolower($hub))) {
                return $hub;
            }
        }

        return $city ?: self::HUB_CITY;
    }

    /**
     * Routes disponibles pour la creation de manifeste.
     * Affichage simple : "Bizerte  Tunis" (sans hub intermediaire visible).
     * Le routage via hub reste gere en interne par createManifest().
     */
    private function destinationsForOriginDepot(?Depot $originDepot, string $manifestType): array
    {
        if ($manifestType === 'return') {
            return [['value' => self::HUB_CITY, 'label' => 'Retour  ' . self::HUB_CITY . ' (Hub central)']];
        }

        $originCity  = $this->depotCityLabel($originDepot);
        $originLower = strtolower($originCity);
        $hubLower    = strtolower(self::HUB_CITY);

        $routes = [];
        foreach (self::HUB_DEPOT_CITIES as $dest) {
            if (strtolower($dest) === $originLower) {
                continue; // pas de route vers soi-meme
            }

            $isDirectToHub = strtolower($dest) === $hubLower;
            $isFromHub     = $originLower === $hubLower;

            if ($isDirectToHub || $isFromHub) {
                // Trajet direct (BizerteSousse ou SousseMedenine)
                $label = $originCity . '  ' . $dest;
            } else {
                // Trajet via hub (BizerteSousseMedenine)
                $label = $originCity . '  ' . self::HUB_CITY . '  ' . $dest . ' (via hub)';
            }

            $routes[] = ['value' => $dest, 'label' => $label];
        }

        return $routes;
    }

    private function isHubDepot(?Depot $depot): bool
    {
        return $this->normalize($this->depotRoutingCity($depot)) === $this->normalize(self::HUB_CITY);
    }

    private function depotRoutingCity(?Depot $depot): string
    {
        if (!$depot instanceof Depot) {
            return self::HUB_CITY;
        }

        $candidates = array_merge(
            [(string) $depot->region, (string) $depot->location],
            $this->depotDeliveryZones($depot),
            [(string) $depot->name]
        );

        foreach ($candidates as $candidate) {
            $matched = $this->matchDestinationOption((string) $candidate);
            if ($matched !== null) {
                return $matched;
            }
        }

        return trim((string) ($depot->region ?: $depot->location ?: $depot->name ?: self::HUB_CITY));
    }

    private function matchDestinationOption(string $value): ?string
    {
        $normalizedValue = $this->normalize($value);

        if ($normalizedValue === '') {
            return null;
        }

        foreach ($this->destinationOptions() as $option) {
            $normalizedOption = $this->normalize($option);

            if (
                $normalizedValue === $normalizedOption
                || str_contains($normalizedValue, $normalizedOption)
                || str_contains($normalizedOption, $normalizedValue)
            ) {
                return $option;
            }
        }

        return null;
    }

    /**
     * Calcule l'itineraire d'un colis selon la logique hub Sousse.
     * - Si l'origine OU la destination est Sousse : trajet direct
     * - Sinon : passage obligatoire par Sousse (hub central)
     */
    public function routeForTransfer(string $originCity, string $destinationCity): array
    {
        $hub = self::HUB_CITY;
        $originNorm = $this->normalize($originCity);
        $destNorm = $this->normalize($destinationCity);
        $hubNorm = $this->normalize($hub);

        if ($originNorm === $hubNorm || $destNorm === $hubNorm) {
            return [
                'is_direct' => true,
                'via_hub' => false,
                'legs' => 1,
                'route_label' => $originCity . '  ' . $destinationCity,
                'current_leg' => 1,
                'current_leg_label' => 'Trajet direct  ' . $originCity . '  ' . $destinationCity,
                'next_leg_label' => null,
            ];
        }

        // Trajet indirect : via Sousse
        $isLeg1 = $destNorm === $hubNorm; // leg1: origine  Sousse
        return [
            'is_direct' => false,
            'via_hub' => true,
            'legs' => 2,
            'route_label' => $originCity . '  ' . $hub . '  ' . $destinationCity,
            'current_leg' => $originNorm !== $hubNorm ? 1 : 2,
            'current_leg_label' => $originCity . '  ' . $hub . ' (leg 1  arrivee hub)',
            'next_leg_label' => $hub . '  ' . $destinationCity . ' (leg 2  destination finale)',
        ];
    }

    /**
     * Retourne les destinations valides pour un depot origine.
     *
     * LOGIQUE REELLE :
     * - Depuis Sfax  tu peux envoyer a Nabeul, Tunis, Gafsa...
     *   Le systeme creera automatiquement un trajet SfaxSousse (Leg 1)
     *   et a l'arrivee a Sousse, un Leg 2 sera cree : SousseNabeul
     * - Depuis Sousse (hub)  tu envoies directement a la ville finale
     * - Pour les retours : toujours  Sousse
     */
    public function validDestinationsForOrigin(string $originDepotName, string $manifestType): array
    {
        if ($manifestType === 'return') {
            return [self::HUB_CITY];
        }

        $hubNorm = $this->normalize(self::HUB_CITY);
        $originNorm = $this->normalize($originDepotName);

        // Toutes les villes disponibles  exclure la ville d'origine elle-meme
        $all = $this->destinationOptions();
        return array_values(array_filter($all, fn ($d) => $this->normalize($d) !== $originNorm));
    }

    private function manifestCandidateRows(array $context): array
    {
        $originDepot  = $context['selectedDepot'] ?: $context['hubDepot'];
        $originCity   = $this->depotCityLabel($originDepot);
        $originNorm   = strtolower($originCity);
        $rows         = [];

        // Toutes les destinations hub, sauf l'origine
        foreach (self::HUB_DEPOT_CITIES as $destination) {
            if (strtolower($destination) === $originNorm) {
                continue;
            }
            $rows[] = [
                'type'       => 'delivery',
                'type_label' => self::MANIFEST_TYPES['delivery'],
                'destination'=> $destination,
                'count'      => $this->eligibleOrdersForManifest('delivery', $destination, $originDepot)->count(),
            ];
        }

        $rows[] = [
            'type' => 'return',
            'type_label' => self::MANIFEST_TYPES['return'],
            'destination' => self::HUB_CITY,
            'count' => $this->eligibleOrdersForManifest('return', self::HUB_CITY, $originDepot)->count(),
        ];

        return $rows;
    }

    private function openManifestOptions(array $context): Collection
    {
        return $this->visibleManifestQuery($context)
            ->withCount('orders')
            ->whereDoesntHave('scanSessions', fn (Builder $query) => $query->where('status', 'open'))
            ->whereIn('status', ['planned', 'in_scan'])
            ->orderBy('manifest_date')
            ->orderBy('number')
            ->get();
    }

    private function eligibleOrdersForManifest(string $manifestType, string $destinationName, ?Depot $originDepot): Builder
    {
        return Order::query()
            ->when($manifestType === 'delivery', function (Builder $builder) use ($destinationName) {
                // Comparaison insensible a la casse ET aux accents (Medenine = Medenine)
                $lower = Str::lower($destinationName);
                $ascii = Str::lower((string) Str::ascii($destinationName));
                $builder->where(function (Builder $scope) use ($lower, $ascii, $destinationName) {
                    $scope->whereRaw('LOWER(city) = ?', [$lower])
                          ->orWhere('city', $destinationName);
                    if ($ascii !== $lower) {
                        $scope->orWhereRaw('LOWER(city) = ?', [$ascii]);
                    }
                })
                ->whereNotIn('order_status', ['Livre', 'Retour final', 'Retour recu']);
            })
            ->when($manifestType === 'return', function (Builder $builder) {
                $builder->whereIn('order_status', ['Retour', 'Retour depot', 'Retour final', 'Retour recu']);
            })
            ->whereDoesntHave('transferManifests', function (Builder $query) {
                $query->whereIn('transfer_manifests.status', self::MANIFEST_ACTIVE_STATUSES);
            })
            ->when($originDepot instanceof Depot, function (Builder $builder) use ($originDepot) {
                $builder->where(function (Builder $scope) use ($originDepot) {
                    $scope->whereNull('current_depot')
                        ->orWhere('current_depot', 'like', '%' . $originDepot->name . '%')
                        ->orWhere('current_depot', 'like', '%' . $originDepot->code . '%')
                        ->orWhere('current_depot', 'like', '%' . self::HUB_CITY . '%');
                });
            });
    }

    private function findDepotForDestination(string $destinationName): ?Depot
    {
        $normalized = $this->normalize($destinationName);

        return Depot::query()
            ->active()
            ->get()
            ->first(function (Depot $depot) use ($normalized) {
                // 1 Priorite : cityLabel extrait du displayLabel (le plus fiable)
                //    Ex: "IZO-1 - Bizerte"  "Bizerte", "DEP008 - sousse"  "sousse"
                $cityLabel = $this->normalize($this->depotCityLabel($depot));
                if ($cityLabel !== '' && (
                    $cityLabel === $normalized
                    || str_contains($cityLabel, $normalized)
                    || str_contains($normalized, $cityLabel)
                )) {
                    return true;
                }

                // 2 Fallback : nom du depot
                $normalizedName = $this->normalize((string) $depot->name);
                if ($normalizedName !== '' && (
                    $normalizedName === $normalized
                    || str_contains($normalizedName, $normalized)
                    || str_contains($normalized, $normalizedName)
                )) {
                    return true;
                }

                // 3 Delivery zones uniquement (pas region/location  trop souvent faux)
                $deliveryZones = $this->depotDeliveryZones($depot);
                foreach ($deliveryZones as $zone) {
                    $nz = $this->normalize((string) $zone);
                    if ($nz !== '' && $nz === $normalized) {
                        return true;
                    }
                }

                return false;
            });
    }

    private function depotDeliveryZones(Depot $depot): array
    {
        $zones = $depot->delivery_zone;

        if (is_array($zones)) {
            return array_values(array_filter(array_map('strval', $zones)));
        }

        $raw = trim((string) $zones);
        if ($raw === '') {
            return [];
        }

        if (Str::startsWith($raw, '[')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map('strval', $decoded)));
            }
        }

        return array_values(array_filter(array_map('trim', preg_split('/[|,;]/', $raw) ?: [])));
    }

    private function findOrderFromScan(string $value): ?Order
    {
        // Construire la liste des valeurs candidates (original + decode AZERTY)
        $candidates = collect([$value, $this->decodeAzertyForScan($value)])
            ->unique()
            ->values();

        foreach ($candidates as $v) {
            // Format QR interne : #CMD-0042 ou CMD-42  ID numerique
            if (preg_match('/^#?CMD-?0*(\d+)$/i', $v, $m)) {
                $order = Order::find((int) $m[1]);
                if ($order instanceof Order) {
                    return $order;
                }
            }

            // ID numerique brut
            if (ctype_digit($v)) {
                $order = Order::find((int) $v);
                if ($order instanceof Order) {
                    return $order;
                }
            }

            // Code-barres et references
            $order = Order::query()
                ->where('external_barcode', $v)
                ->orWhere('integration_barcode', $v)
                ->orWhere('internal_reference', $v)
                ->latest('id')
                ->first();

            if ($order instanceof Order) {
                return $order;
            }
        }

        return null;
    }

    /**
     * Convertit un code scanne en AZERTY-inverse vers sa valeur reelle.
     * Ex: "aaaa&aa_e&_""  "000010082183"
     * Retourne la valeur originale si aucun caractere AZERTY n'est detecte.
     */
    private function decodeAzertyForScan(string $value): string
    {
        static $azertyOnly = ['a', 'e', 'e', 'c', '"', "'", '(', ')'];

        $hasAzerty = false;
        foreach ($azertyOnly as $char) {
            if (str_contains($value, $char)) {
                $hasAzerty = true;
                break;
            }
        }

        if (! $hasAzerty) {
            return $value;
        }

        return strtr($value, [
            'a' => '0', '&' => '1', 'e' => '2', '"' => '3', "'" => '4',
            '(' => '5', '-' => '6', 'e' => '7', '_' => '8', 'c' => '9',
            ')' => '-',
        ]);
    }

    private function orderMatchesManifest(Order $order, TransferManifest $manifest): bool
    {
        if ($manifest->manifest_type === 'return') {
            return $this->normalize($manifest->destination_name) === $this->normalize(self::HUB_CITY)
                && in_array((string) $order->order_status, ['Retour', 'Retour depot', 'Retour final', 'Retour recu'], true);
        }

        // Pour un manifeste via_hub : la destination_name est le hub (Sousse),
        // mais les colis sont ceux dont city = final_destination_name (ex: Sfax)
        $compareDestination = ($manifest->via_hub && $manifest->final_destination_name)
            ? $manifest->final_destination_name
            : $manifest->destination_name;

        return $this->normalize((string) $order->city) === $this->normalize($compareDestination);
    }

    private function actualDestinationForManifest(Order $order, TransferManifest $manifest): string
    {
        if ($manifest->manifest_type === 'return') {
            return $this->isReturnOrder($order) ? self::HUB_CITY : (string) $order->city;
        }

        return (string) $order->city;
    }

    /**
     * Resout un bon de chargement depuis le scan d'un code-barres/QR de manifeste.
     *
     * Accepte :
     *   - Numero de manifeste  : MNF-001
     *   - Numero de chargement : CHG-003
     *   - ID numerique d'un de ces deux modeles
     *
     * Retourne le chargement le plus pertinent pour ce depot :
     *   - Leg 1 si ce depot est la destination du Leg 1 (Sousse en escale)
     *   - Leg 2 si ce depot est la destination du Leg 2 (destination finale)
     *   - Le seul loading disponible sinon
     */
    public function resolveLoadingFromManifestScan(array $context, string $scannedValue): ?TransferLoading
    {
        $value = trim($scannedValue);

        //  1. Chercher un chargement directement par son numero 
        $loading = TransferLoading::query()
            ->when(!$context['isAdmin'], function (Builder $q) use ($context) {
                $q->where(function (Builder $scope) use ($context) {
                    $scope->whereIn('source_depot_id', $context['accessibleDepotIds'])
                        ->orWhereIn('destination_depot_id', $context['accessibleDepotIds']);
                });
            })
            ->where('number', $value)
            ->with(['manifest', 'sourceDepot', 'destinationDepot'])
            ->first();

        if ($loading instanceof TransferLoading) {
            return $loading;
        }

        //  2. Chercher le manifeste par numero ou ID 
        $manifest = TransferManifest::query()
            ->where('number', $value)
            ->when(ctype_digit($value), fn (Builder $q) => $q->orWhere('id', (int) $value))
            ->with(['loadings.sourceDepot', 'loadings.destinationDepot', 'originDepot', 'destinationDepot'])
            ->first();

        if (!$manifest instanceof TransferManifest) {
            return null;
        }

        //  3. Auto-corriger le manifeste si necessaire 
        $this->fixDeliveryViaHubIfNeeded($manifest);
        $manifest->refresh()->load(['loadings.sourceDepot', 'loadings.destinationDepot']);

        $depotIds = $context['accessibleDepotIds'];

        //  4. Priorite : loading dont ce depot est la DESTINATION 
        $loadingAsDestination = $manifest->loadings
            ->filter(fn (TransferLoading $l) => in_array((int) $l->destination_depot_id, $depotIds, true))
            ->sortByDesc('leg')
            ->first();

        if ($loadingAsDestination instanceof TransferLoading) {
            return $loadingAsDestination;
        }

        //  5. Fallback A : loading dont ce depot est la SOURCE 
        $loadingAsSource = $manifest->loadings
            ->filter(fn (TransferLoading $l) => in_array((int) $l->source_depot_id, $depotIds, true))
            ->sortByDesc('leg')
            ->first();

        if ($loadingAsSource instanceof TransferLoading) {
            return $loadingAsSource;
        }

        //  6. Fallback B : via_hub + depot actuel = hub 
        // Au hub Sousse, meme si les depot_id sont mal renseignes, on cherche
        // par nom de ville dans destination_name du loading
        if ($manifest->via_hub && !$manifest->loadings->isEmpty()) {
            $accessibleCities = Depot::query()
                ->whereIn('id', $depotIds)
                ->get()
                ->flatMap(fn (Depot $d) => [
                    $this->normalize($d->name),
                    $this->normalize($d->region ?? ''),
                    $this->normalize($this->depotCityLabel($d)),
                ])
                ->filter()
                ->unique()
                ->values()
                ->all();

            $byDestName = $manifest->loadings
                ->filter(fn (TransferLoading $l) =>
                    in_array($this->normalize($l->destination_name), $accessibleCities, true)
                )
                ->sortByDesc('leg')
                ->first();

            if ($byDestName instanceof TransferLoading) {
                return $byDestName;
            }
        }

        //  7. Fallback C : un seul loading sur ce manifeste  le retourner quand meme 
        if ($manifest->loadings->count() === 1) {
            return $manifest->loadings->first();
        }

        return null;
    }

    /** Determine si ce chargement est un arret intermediaire au hub (Leg 1 d'un trajet via_hub). */
    private function isHubLeg1(TransferLoading $loading): bool
    {
        if ((int) $loading->leg !== 1) {
            return false;
        }

        $loading->loadMissing(['manifests', 'destinationDepot']);

        $destinationIsHub = $this->normalize($this->depotCityLabel($loading->destinationDepot)) === $this->normalize(self::HUB_CITY)
            || $this->normalize((string) ($loading->destinationDepot?->name ?? '')) === $this->normalize(self::HUB_CITY);

        $hasViaHubManifest = $loading->manifests->contains(function (TransferManifest $manifest) {
            return (bool) $manifest->via_hub;
        });

        return $destinationIsHub && $hasViaHubManifest;
    }

    private function isReturnOrder(Order $order): bool
    {
        return in_array((string) $order->order_status, ['Retour', 'Retour depot', 'Retour final', 'Retour recu'], true);
    }

    private function normalizeManifestRoute(TransferManifest $manifest): void
    {
        //  Correction manifestes delivery dont via_hub est mal calcule 
        // Cas : BizerteSfax cree avec via_hub=false ou destination_name=Sfax (bug region depot)
        if ($manifest->manifest_type === 'delivery') {
            $this->fixDeliveryViaHubIfNeeded($manifest);
        }

        if ($manifest->manifest_type !== 'return') {
            return;
        }

        $destinationDepot = $this->findDepotForDestination(self::HUB_CITY);
        $updates = [];

        if ($this->normalize((string) $manifest->destination_name) !== $this->normalize(self::HUB_CITY)) {
            $updates['destination_name'] = self::HUB_CITY;
        }

        if ((int) $manifest->destination_depot_id !== (int) $destinationDepot?->id) {
            $updates['destination_depot_id'] = $destinationDepot?->id;
        }

        if ($updates !== []) {
            $manifest->forceFill($updates)->save();
        }

        TransferScanSession::query()
            ->where('transfer_manifest_id', $manifest->id)
            ->where(function (Builder $query) use ($destinationDepot) {
                $query->where('destination_name', '!=', self::HUB_CITY);
                if ($destinationDepot?->id !== null) {
                    $query->orWhereNull('destination_depot_id')
                        ->orWhere('destination_depot_id', '!=', $destinationDepot->id);
                }
            })
            ->update([
                'destination_name' => self::HUB_CITY,
                'destination_depot_id' => $destinationDepot?->id,
                'updated_at' => now(),
            ]);

        TransferLoading::query()
            ->where('transfer_manifest_id', $manifest->id)
            ->where(function (Builder $query) use ($destinationDepot) {
                $query->where('destination_name', '!=', self::HUB_CITY);
                if ($destinationDepot?->id !== null) {
                    $query->orWhereNull('destination_depot_id')
                        ->orWhere('destination_depot_id', '!=', $destinationDepot->id);
                }
            })
            ->update([
                'destination_name' => self::HUB_CITY,
                'destination_depot_id' => $destinationDepot?->id,
                'updated_at' => now(),
            ]);
    }

    private function normalizeSessionRoute(TransferScanSession $session, TransferManifest $manifest): void
    {
        $updates = [];

        if ((string) $session->destination_name !== (string) $manifest->destination_name) {
            $updates['destination_name'] = $manifest->destination_name;
        }

        if ((int) $session->destination_depot_id !== (int) $manifest->destination_depot_id) {
            $updates['destination_depot_id'] = $manifest->destination_depot_id;
        }

        if ($updates !== []) {
            $session->forceFill($updates)->save();
        }
    }

    private function createScanError(
        TransferScanSession $session,
        TransferManifest $manifest,
        ?Order $order,
        string $scannedValue,
        string $reason,
        ?string $actualDestination,
        User $user
    ): TransferScanEvent {
        return TransferScanEvent::query()->create([
            'transfer_scan_session_id' => $session->id,
            'transfer_manifest_id' => $manifest->id,
            'order_id' => $order?->id,
            'scanned_value' => $scannedValue,
            'result' => 'error',
            'error_reason' => $reason,
            'actual_destination' => $actualDestination,
            'scanned_by' => $user->id,
            'scanned_at' => now(),
        ]);
    }

    private function incrementSessionError(TransferScanSession $session): void
    {
        $session->forceFill([
            'error_count' => (int) $session->error_count + 1,
        ])->save();
    }

    private function createOrUpdateDiscrepancy(array $attributes): TransferDiscrepancy
    {
        return TransferDiscrepancy::query()->updateOrCreate([
            'order_id' => $attributes['order_id'] ?? null,
            'transfer_loading_id' => $attributes['transfer_loading_id'] ?? null,
            'transfer_scan_event_id' => $attributes['transfer_scan_event_id'] ?? null,
            'discrepancy_type' => $attributes['discrepancy_type'],
        ], $attributes);
    }

    private function loadingMetrics(TransferLoading $loading): array
    {
        $loaded = (int) ($loading->total_loaded ?: $loading->manifests()->count());
        $unloaded = (int) ($loading->total_unloaded ?: $loading->manifests()->wherePivot('status', 'unloaded')->count());
        $missing = max(0, $loaded - $unloaded);

        return [
            'loaded' => $loaded,
            'unloaded' => $unloaded,
            'missing' => $missing,
            'conformity_rate' => $loaded > 0 ? round(($unloaded / $loaded) * 100, 1) : 100.0,
        ];
    }

    private function missingOrdersForLoading(TransferLoading $loading): Collection
    {
        // Nouveau flux : le controle principal se fait par manifeste. Le scan colis reste optionnel en cas d'ecart.
        return collect();
    }
    private function normalizeRawScanText(string $value): string
    {
        $value = trim($value);

        // Enlever caracteres invisibles envoyes par certaines douchettes.
        $value = preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?: '';

        // Decoder les entites HTML parfois presentes dans un QR.
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim($value);
    }

    private function repairAzertyManifestScan(string $value): string
    {
        $value = $this->normalizeRawScanText($value);

        if ($value === '') {
            return '';
        }

        // La douchette peut etre en layout FR/AZERTY:
        // ?NF)A&" peut correspondre a MNF-013, et parfois MNF-012 selon encodage.
        $value = strtr($value, [
            '?' => 'M',
            '¿' => 'M',
            ')' => '-',
            'à' => '0',
            'À' => '0',
            'A' => '0',
            '&' => '1',
            'é' => '2',
            'É' => '2',
            '"' => '3',
            "'" => '4',
            '(' => '5',
            'è' => '7',
            'È' => '7',
            '_' => '8',
            'ç' => '9',
            'Ç' => '9',
        ]);

        // Si "M" est devenu autre chose mais NF existe, restaurer MNF.
        $value = preg_replace('/^[^A-Za-z0-9]*NF/i', 'MNF', $value) ?: $value;

        return $value;
    }


    private function cleanTransferScanCode(string $value): string
    {
        $value = $this->normalizeRawScanText($value);

        if ($value === '') {
            return '';
        }

        // Si le QR contient une URL, garder le dernier morceau qui contient MNF ou un numero.
        if (filter_var($value, FILTER_VALIDATE_URL) || str_contains($value, '/')) {
            $parts = preg_split('#[/?&=#]+#', $value);
            $parts = array_values(array_filter(array_map('trim', $parts)));

            for ($i = count($parts) - 1; $i >= 0; $i--) {
                if (preg_match('/MNF|[0-9]{2,}/i', $parts[$i])) {
                    $value = $parts[$i];
                    break;
                }
            }
        }

        $value = $this->repairAzertyManifestScan($value);
        $value = strtoupper($value);

        // Garder uniquement lettres/chiffres/tiret apres reparation.
        $value = preg_replace('/[^A-Z0-9\-]/', '', $value) ?: '';

        // Si la douchette a perdu le M: NF-0012 => MNF-0012
        if (preg_match('/^NF[\-]?\d+$/', $value)) {
            $value = 'M' . $value;
        }

        // Extraire MNF + numero meme si le QR contient du texte autour.
        if (preg_match('/MNF\-?(\d+)/', $value, $m)) {
            return 'MNF-' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
        }

        // Numero seul => MNF-xxx
        if (preg_match('/^\d+$/', $value)) {
            return 'MNF-' . str_pad($value, 3, '0', STR_PAD_LEFT);
        }

        return $value;
    }
    private function findManifestFromScan(string $value): ?TransferManifest
    {
        $raw = $this->normalizeRawScanText($value);
        $candidates = [];

        $add = function (?string $candidate) use (&$candidates) {
            $candidate = trim((string) $candidate);
            if ($candidate === '') {
                return;
            }

            $candidate = strtoupper($candidate);
            $candidates[$candidate] = true;

            // MNF-12 peut exister en base comme MNF-012, MNF-0012, etc.
            if (preg_match('/^MNF\-?0*(\d+)$/', $candidate, $m)) {
                $n = (string) ((int) $m[1]);
                foreach ([3, 4, 5] as $pad) {
                    $candidates['MNF-' . str_pad($n, $pad, '0', STR_PAD_LEFT)] = true;
                }
                $candidates['MNF-' . $n] = true;
                $candidates['MNF' . $n] = true;
            }
        };

        $add($this->cleanTransferScanCode($raw));
        $add($this->cleanTransferScanCode($this->decodeAzertyForScan($raw)));
        $add($this->cleanTransferScanCode($this->repairAzertyManifestScan($raw)));

        // Cas tres frequent: ?NF)A&" = MNF-013 / MNF-012 selon layout douchette.
        if (preg_match('/[?¿]?\s*N\s*F/i', $raw)) {
            $add($this->cleanTransferScanCode('M' . preg_replace('/^[^Nn]*/', '', $raw)));
        }

        $candidateList = array_keys($candidates);

        if (! empty($candidateList)) {
            $manifest = TransferManifest::query()
                ->whereIn(DB::raw('UPPER(number)'), $candidateList)
                ->first();

            if ($manifest instanceof TransferManifest) {
                return $manifest;
            }
        }

        // Dernier recours: chercher par numero extrait, peu importe le nombre de zeros.
        foreach ($candidateList as $candidate) {
            if (preg_match('/MNF\-?0*(\d+)$/', $candidate, $m)) {
                $number = (string) ((int) $m[1]);

                $manifest = TransferManifest::query()
                    ->where('number', 'like', 'MNF-%' . $number)
                    ->orWhere('number', 'like', 'MNF%' . $number)
                    ->first();

                if ($manifest instanceof TransferManifest) {
                    return $manifest;
                }
            }
        }

        return null;
    }


    private function findVisibleOrderForTrace(array $context, string $search): ?Order
    {
        $query = Order::query()
            ->with([
                'histories'           => fn ($builder) => $builder->with('actor:id,name')->orderBy('created_at'),
                'transferManifests'   => fn ($builder) => $builder->with('originDepot:id,name,code', 'destinationDepot:id,name,code'),
                'transferLoadings'    => fn ($builder) => $builder->with('sourceDepot:id,name,code', 'destinationDepot:id,name,code'),
                'transferDiscrepancies',
                'runsheets' => fn ($b) => $b->with('driver:id,name,phone'),
                'shipper:id,name,email,phone',
            ])
            ->where(function (Builder $builder) use ($search) {
                // Recherche par ID numerique
                if (ctype_digit($search)) {
                    $builder->orWhere('id', (int) $search);
                }

                // Code-barres et reference interne
                $builder->orWhere('external_barcode', $search)
                    ->orWhere('integration_barcode', $search)
                    ->orWhere('internal_reference', $search);

                // Recherche par numero de telephone
                // Normaliser : supprimer espaces, +, -, (, )
                $phoneNorm = preg_replace('/[\s\+\-\.\(\)\/]/', '', $search);
                if (strlen($phoneNorm) >= 6) {
                    // Recherche flexible (prefixe pays tolere)
                    $builder->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone,' ',''),'-',''),'+',''),'.','') LIKE ?",
                        ['%' . $phoneNorm . '%']);
                }
            });

        if (!$context['isAdmin']) {
            // Expediteur : peut tracer ses propres commandes directement
            if ($context['isShipper'] ?? false) {
                $query->where('shipper_id', $context['currentUserId']);
            } else {
                // Depot / chef_stock / magasinier :
                // 1) commandes dans leurs manifestes ou chargements
                // 2) OU commandes dont current_depot correspond a un de leurs depots
                $accessibleDepotLabels = Depot::query()
                    ->whereIn('id', $context['accessibleDepotIds'])
                    ->get()
                    ->map(fn (Depot $depot) => $depot->displayLabel())
                    ->all();

                $query->where(function (Builder $builder) use ($context, $accessibleDepotLabels) {
                    $builder->whereHas('transferManifests', function (Builder $manifest) use ($context) {
                        $manifest->whereIn('origin_depot_id', $context['accessibleDepotIds'])
                            ->orWhereIn('destination_depot_id', $context['accessibleDepotIds']);
                    })->orWhereHas('transferLoadings', function (Builder $loading) use ($context) {
                        $loading->whereIn('source_depot_id', $context['accessibleDepotIds'])
                            ->orWhereIn('destination_depot_id', $context['accessibleDepotIds']);
                    });

                    // Commandes physiquement presentes dans un depot accessible
                    if (!empty($accessibleDepotLabels)) {
                        $builder->orWhereIn('current_depot', $accessibleDepotLabels);
                    }
                });
            }
        }

        // Pour une recherche par telephone, on retourne la commande la plus recente
        // (plusieurs commandes peuvent avoir le meme numero)
        return $query->latest('id')->first();
    }

    private function tracePayload(Order $order): array
    {
        $latestLoading      = $order->transferLoadings->sortByDesc('id')->first();
        $latestDiscrepancy  = $order->transferDiscrepancies->sortByDesc('id')->first();

        //  Timeline : toutes les actions historiques
        $timeline = $order->histories
            ->sortBy(fn (OrderHistory $h) => $h->created_at?->timestamp ?? 0)
            ->values()
            ->map(fn (OrderHistory $h) => [
                'id'          => $h->id,
                'action'      => $h->action,
                'title'       => $h->title,
                'description' => $h->description,
                'actor'       => $h->actor?->name ?? 'Systeme',
                'date'        => $h->created_at?->format('d/m/Y'),
                'time'        => $h->created_at?->format('H:i'),
                'created_at'  => $h->created_at?->toIso8601String(),
                'changes'     => $this->normalizeHistoryChanges($h->field_changes),
                'private_note'=> $h->private_note,
                'type'        => $this->classifyHistoryEvent($h),
            ]);

        // ── Événements synthétiques : tournées clôturées (non-livraison) ─────
        // Pour chaque runsheet fermée dont la commande n'a pas été livrée,
        // on injecte un événement explicite dans la timeline.
        $syntheticEvents = collect();

        $order->runsheets
            ->filter(fn ($rs) => $rs->status === 'closed' && $rs->closed_at !== null)
            ->each(function ($rs) use (&$syntheticEvents, $order) {
                // Vérifier si la commande a été livrée APRÈS la clôture de ce runsheet
                $deliveredAfter = $order->histories
                    ->filter(fn (OrderHistory $h) =>
                        $h->created_at?->gt($rs->closed_at) &&
                        str_contains(strtolower((string) ($h->title ?? '')), 'livr')
                    )
                    ->isNotEmpty();

                if (!$deliveredAfter) {
                    $driverName = $rs->driver?->name ?? $rs->driverUser?->name ?? 'Livreur';
                    $syntheticEvents->push([
                        'id'           => 'syn_rs_' . $rs->id,
                        'action'       => 'runsheet_closed',
                        'title'        => 'Tournée clôturée',
                        'description'  => 'Commande non livrée',
                        'actor'        => $driverName,
                        'date'         => $rs->closed_at->format('d/m/Y'),
                        'time'         => $rs->closed_at->format('H:i'),
                        'created_at'   => $rs->closed_at->toIso8601String(),
                        'changes'      => [],
                        'private_note' => $rs->notes ?: null,
                        'type'         => 'runsheet_closed',
                        'synthetic'    => true,
                    ]);
                }
            });

        // ── Événements synthétiques : retour au dépôt ─────────────────────────
        // Détecter les transitions de statut "En livraison" → "Au dépôt" dans l'historique.
        $order->histories
            ->filter(fn (OrderHistory $h) => $this->isDepotReturnEvent($h))
            ->each(function (OrderHistory $h) use (&$syntheticEvents, $order) {
                $changes = $this->normalizeHistoryChanges($h->field_changes);
                $statusChange = collect($changes)->first(fn ($c) => str_contains(strtolower($c['label'] ?? ''), 'statut'));
                $syntheticEvents->push([
                    'id'           => 'syn_ret_' . $h->id,
                    'action'       => 'depot_return',
                    'title'        => 'Retour au dépôt',
                    'description'  => 'Colis réintégré au dépôt ' . ($order->current_depot ?? ''),
                    'actor'        => $h->actor?->name ?? 'Système',
                    'date'         => $h->created_at?->format('d/m/Y'),
                    'time'         => $h->created_at?->format('H:i'),
                    'created_at'   => $h->created_at?->toIso8601String(),
                    'changes'      => $statusChange
                        ? [['label' => 'Statut', 'old' => $statusChange['old'] ?? '—', 'new' => $statusChange['new'] ?? '—']]
                        : [['label' => 'Statut', 'old' => 'En livraison', 'new' => 'Au dépôt']],
                    'private_note' => null,
                    'type'         => 'depot_return',
                    'synthetic'    => true,
                ]);
            });

        // Fusionner et re-trier la timeline avec les événements synthétiques
        if ($syntheticEvents->isNotEmpty()) {
            $timeline = $timeline
                ->concat($syntheticEvents)
                ->sortBy('created_at')
                ->values();
        }

        //  Manifestes : trajet complet 
        $manifests = $order->transferManifests->sortBy('id')->map(function ($m) {
            $route = $m->originDepot?->name ?? 'Hub';
            if ($m->via_hub && $m->final_destination_name) {
                $route .= '  ' . $m->destination_name . '  ' . $m->final_destination_name;
            } else {
                $route .= '  ' . $m->destination_name;
            }
            return [
                'number'   => $m->number,
                'type'     => $m->manifest_type === 'return' ? 'Retour' : 'Livraison',
                'route'    => $this->traceManifestRoute($m),
                'status'   => $m->status,
                'date'     => optional($m->manifest_date)->format('d/m/Y'),
                'via_hub'  => (bool) $m->via_hub,
            ];
        })->values();

        //  Chargements : camions + chauffeurs
        // Lookup téléphone chauffeur par correspondance de nom dans users
        $driverNames = $order->transferLoadings
            ->pluck('driver_name')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $driverPhoneMap = User::whereIn('name', $driverNames)
            ->get(['id', 'name', 'phone'])
            ->keyBy('name');

        $loadings = $order->transferLoadings->sortBy('id')->map(fn ($l) => [
            'number'            => $l->number,
            'route'             => ($l->sourceDepot?->name ?? '?') . ' → ' . ($l->destination_name ?? '?'),
            'driver_name'       => $l->driver_name,
            'driver_phone'      => $driverPhoneMap->get((string) $l->driver_name)?->phone ?? null,
            'truck_registration'=> $l->truck_registration,
            'status'            => $l->status,
            'departed_at'       => optional($l->departed_at)?->format('d/m/Y H:i'),
            'arrived_at'        => optional($l->arrived_at)?->format('d/m/Y H:i'),
            'total_loaded'      => (int) $l->total_loaded,
        ])->values();

        //  Runsheets : tournees livreur 
        $runsheets = $order->runsheets->sortByDesc('id')->map(fn ($rs) => [
            'id'           => $rs->id,
            'status'       => $rs->status,
            'driver'       => $rs->driver?->name ?? ($rs->driverUser?->name ?? ''),
            'driver_phone' => $rs->driver?->phone ?? null,
            'opened_at'    => optional($rs->opened_at)?->format('d/m/Y H:i'),
            'closed_at'    => optional($rs->closed_at)?->format('d/m/Y H:i'),
            'notes'        => $rs->notes,
        ])->values();

        //  Statut courant 
        $isMissing = $latestDiscrepancy?->discrepancy_type === 'missing'
            && $latestDiscrepancy->investigation_status === 'investigating';

        return [
            'order'            => $order,
            //  Infos client / colis 
            'client_name'      => $order->client_name,
            'phone'            => $order->phone,
            'city'             => $order->city,
            'locality'         => $order->locality,
            'address'          => $order->address,
            'content'          => $order->content,
            'cod_amount'       => number_format((float) $order->total, 3, ',', ' ') . ' DT',
            'package_type'     => $order->package_type,
            'package_count'    => (int) $order->package_count,
            'fragile'          => (bool) $order->fragile,
            'allow_open'       => (bool) $order->allow_open,
            'notes'            => $order->notes,
            'private_note'     => $order->private_note,
            'external_barcode' => $order->external_barcode,
            'shipper_name'     => $order->shipper?->name ?? $order->sender,
            //  Statuts 
            'destination'      => $order->city,
            'current_depot'    => $order->current_depot,
            'current_status'   => $isMissing ? 'Manquant' : (string) $order->order_status,
            'payment_status'   => $order->payment_status,
            'is_missing'       => $isMissing,
            //  Dernier camion 
            'voyage_number'         => $latestLoading?->number,
            'driver_name'           => $latestLoading?->driver_name,
            'truck_registration'    => $latestLoading?->truck_registration,
            //  Collections detaillees 
            'manifests'  => $manifests,
            'loadings'   => $loadings,
            'runsheets'  => $runsheets,
            'timeline'   => $timeline,
        ];
    }

    /**
     * Classifie un événement d'historique pour le rendu timeline côté front.
     * Retourne un type lisible : 'depot_return' | 'runsheet_closed' | 'delivery' | 'status' | 'scan' | 'default'
     */
    private function classifyHistoryEvent(OrderHistory $h): string
    {
        $title  = strtolower((string) ($h->title ?? ''));
        $action = strtolower((string) ($h->action ?? ''));
        $desc   = strtolower((string) ($h->description ?? ''));
        $all    = $title . ' ' . $action . ' ' . $desc;

        if ($this->isDepotReturnEvent($h))              return 'depot_return';
        if (str_contains($all, 'non livr'))             return 'runsheet_closed';
        if (str_contains($all, 'livr'))                 return 'delivery';
        if (str_contains($all, 'scan'))                 return 'scan';
        if (str_contains($all, 'chargement'))           return 'loading';
        if (str_contains($all, 'transfer'))             return 'transfer';

        return 'status';
    }

    /**
     * Vérifie si un événement historique correspond à un retour au dépôt.
     */
    private function isDepotReturnEvent(OrderHistory $h): bool
    {
        $title  = strtolower((string) ($h->title ?? ''));
        $desc   = strtolower((string) ($h->description ?? ''));
        $action = strtolower((string) ($h->action ?? ''));

        // Titres/descriptions explicites
        if (str_contains($title . $desc . $action, 'retour') && str_contains($title . $desc . $action, 'depot')) {
            return true;
        }

        // Transition de statut "En livraison" → "Au dépôt"
        $changes = $h->field_changes;
        if (!is_array($changes)) return false;

        foreach ($changes as $change) {
            $old = strtolower((string) ($change['old'] ?? ''));
            $new = strtolower((string) ($change['new'] ?? ''));
            if (
                (str_contains($old, 'livraison') || str_contains($old, 'en cours')) &&
                (str_contains($new, 'depot') || str_contains($new, 'retour'))
            ) {
                return true;
            }
        }

        return false;
    }

    private function displayDepotLabel(?Depot $depot): string
    {
        return $depot instanceof Depot ? $depot->displayLabel() : '';
    }

    private function displayOrderId(Order $order): string
    {
        return '#CMD-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
    }

    private function normalize(string $value): string
    {
        return (string) Str::of($value)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', ' ')
            ->trim();
    }

    private function nullableText(string $value): ?string
    {
        $value = trim($value);

        return $value !== '' ? $value : null;
    }

    private function nextNumber(string $prefix, string $modelClass): string
    {
        $lastNumber = $modelClass::query()
            ->where('number', 'like', $prefix . '-%')
            ->latest('id')
            ->value('number');

        if (!is_string($lastNumber) || !preg_match('/(\d+)$/', $lastNumber, $matches)) {
            return $prefix . '-001';
        }

        return sprintf('%s-%03d', $prefix, ((int) $matches[1]) + 1);
    }

    private function recordHistory(
        Order $order,
        string $action,
        string $title,
        ?string $description = null,
        array $fieldChanges = []
    ): void {
        OrderHistory::query()->create([
            'order_id' => $order->id,
            'actor_id' => auth()->id(),
            'action' => $action,
            'title' => $title,
            'description' => $description,
            'field_changes' => $fieldChanges === [] ? null : $fieldChanges,
        ]);
    }

    private function syncOrderAtUnloadDestination(Order $order, string $destinationLabel, string $destinationStatus): array
    {
        $oldDepot = (string) $order->current_depot;
        $oldStatus = (string) $order->order_status;
        $updates = [];
        $changes = [];

        if ($oldDepot !== $destinationLabel) {
            $updates['current_depot'] = $destinationLabel;
            $changes[] = ['label' => 'Depot', 'old' => $oldDepot, 'new' => $destinationLabel];
        }

        if ($oldStatus !== $destinationStatus) {
            $updates['order_status'] = $destinationStatus;
            $changes[] = ['label' => 'Statut', 'old' => $oldStatus, 'new' => $destinationStatus];
        }

        if ($updates !== []) {
            $order->forceFill($updates)->save();
        }

        return $changes;
    }

    private function arrivalStatusForManifest(?TransferManifest $manifest): string
    {
        return $manifest?->manifest_type === 'return'
            ? IntegrationCatalogService::STATUS_RETURN_DEPOT
            : IntegrationCatalogService::STATUS_IN_DEPOT;
    }

    /**
     * Statut d'arrivee selon le leg et le type de trajet.
     * Leg 1 via_hub (escale Sousse)  'Escale Sousse' (pas encore livre)
     * Leg 2 ou trajet direct        statut normal (Au depot / Retour depot)
     */
    private function arrivalStatusForLoading(TransferLoading $loading): string
    {
        if ($this->isHubLeg1($loading)) {
            return 'Escale ' . self::HUB_CITY;
        }

        return $this->arrivalStatusForManifest($loading->manifest);
    }

    private function traceManifestRoute(TransferManifest $manifest): string
    {
        $originLabel = $manifest->originDepot?->displayLabel()
            ?: ($manifest->originDepot?->name ?? 'Hub');

        if ($manifest->manifest_type === 'return') {
            return $originLabel . ' -> ' . self::HUB_CITY;
        }

        if ((bool) $manifest->via_hub) {
            return $originLabel . ' -> ' . self::HUB_CITY . ' -> ' . $manifest->destination_name;
        }

        return $originLabel . ' -> ' . $manifest->destination_name;
    }

    private function normalizeHistoryChanges(mixed $changes): array
    {
        if (!is_array($changes)) {
            return [];
        }

        $normalized = [];

        foreach ($changes as $key => $change) {
            $label = is_string($key)
                ? Str::headline(str_replace(['-', '_'], ' ', $key))
                : 'Champ';

            if (is_array($change)) {
                $normalized[] = array_filter([
                    'label' => $change['label'] ?? $label,
                    'old' => $change['old'] ?? null,
                    'new' => $change['new'] ?? null,
                    'value' => $change['value'] ?? null,
                ], static fn ($value) => $value !== null);

                continue;
            }

            $normalized[] = [
                'label' => $label,
                'value' => is_scalar($change) ? (string) $change : json_encode($change, JSON_UNESCAPED_UNICODE),
            ];
        }

        return array_values(array_filter($normalized, static fn (array $change) => count($change) > 1));
    }
}