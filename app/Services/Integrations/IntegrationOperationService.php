<?php

namespace App\Services\Integrations;

use App\Models\Integration;
use App\Models\IntegrationOperation;
use App\Models\Order;
use App\Services\Notifications\AdminNotificationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class IntegrationOperationService
{
    public function __construct(private readonly IntegrationCatalogService $catalog)
    {
    }

    public function typeMeta(string $type): array
    {
        return match ($type) {
            'send' => [
                'label' => 'Envoi',
                'history_title' => 'Historique des envois',
                'history_subtitle' => 'Suivez les lots de commandes envoyes au partenaire',
                'cta' => 'Envoyer les commandes',
                'summary_label' => "Resume d'envoi",
                'scan_title' => 'Scanner les commandes a envoyer',
                'scan_subtitle' => 'Le lecteur reste focalise pour enchainer les scans vers le partenaire.',
            ],
            'receive' => [
                'label' => 'Reception',
                'history_title' => 'Historique des receptions',
                'history_subtitle' => 'Controlez les colis retournes ou recus depuis le partenaire',
                'cta' => 'Recevoir les commandes',
                'summary_label' => 'Resume de reception',
                'scan_title' => 'Scanner les commandes a recevoir',
                'scan_subtitle' => 'Le lecteur reste focalise pour enregistrer les colis de retour integration.',
            ],
            'payment' => [
                'label' => 'Paiement',
                'history_title' => 'Historique des paiements partenaire',
                'history_subtitle' => 'Confirmez les encaissements reels recus du partenaire sans toucher au paiement client',
                'cta' => 'Confirmer le paiement partenaire',
                'summary_label' => 'Resume de paiement partenaire',
                'scan_title' => 'Scanner les commandes reglees par le partenaire',
                'scan_subtitle' => 'Scannez les colis deja regles pour confirmer le paiement integration.',
            ],
        };
    }

    public function paginatedOperations(Integration $integration, string $type, string $search = '', string $visibility = 'all'): LengthAwarePaginator
    {
        $operationsQuery = $integration->operations()
            ->where('type', $type)
            ->with(['openedBy', 'closedBy', 'orders:id'])
            ->withCount('orders')
            ->latest('opened_at');

        if ($visibility === 'open') {
            $operationsQuery->where('status', 'open');
        } elseif ($visibility === 'closed') {
            $operationsQuery->where('status', 'closed');
        }

        if ($search !== '') {
            $operationsQuery->where(function (Builder $query) use ($search) {
                if (ctype_digit($search)) {
                    $query->orWhere('id', (int) $search);
                }

                $query->orWhere('notes', 'like', '%' . $search . '%')
                    ->orWhereHas('orders', function (Builder $orders) use ($search) {
                        $orders->where('client_name', 'like', '%' . $search . '%')
                            ->orWhere('external_barcode', 'like', '%' . $search . '%')
                            ->orWhere('integration_barcode', 'like', '%' . $search . '%')
                            ->orWhere('internal_reference', 'like', '%' . $search . '%');

                        if (ctype_digit($search)) {
                            $orders->orWhere('orders.id', (int) $search);
                        }
                    });
            });
        }

        return $operationsQuery->paginate(12)->withQueryString();
    }

    public function createOperation(Integration $integration, string $type): IntegrationOperation
    {
        if (!$integration->isActive()) {
            throw new RuntimeException('Integration inactive.');
        }

        if (!$this->eligibleOrders($integration, $type)->exists()) {
            throw new RuntimeException("Impossible d'ouvrir une operation vide. Aucune commande n'est eligible pour ce flux.");
        }

        return $integration->operations()->create([
            'type' => $type,
            'status' => 'open',
            'opened_by' => auth()->id(),
            'opened_at' => now(),
        ]);
    }

    public function scanOrder(Integration $integration, string $type, IntegrationOperation $operation, string $barcode): Order
    {
        $this->ensureOpenOperation($integration, $type, $operation);

        $barcode = trim($barcode);
        $numericId = preg_replace('/\D+/', '', $barcode);

        $order = Order::query()
            ->where('integration_id', $integration->id)
            ->where(function (Builder $query) use ($barcode, $numericId) {
                $query->where('external_barcode', $barcode)
                    ->orWhere('integration_barcode', $barcode)
                    ->orWhere('internal_reference', $barcode);

                if ($numericId !== '') {
                    $query->orWhere('id', (int) $numericId);
                }
            })
            ->first();

        if (!$order) {
            throw new RuntimeException('Commande introuvable pour cette integration avec ce code.');
        }

        if (!$this->eligibleOrders($integration, $type)->where('orders.id', $order->id)->exists()) {
            throw new RuntimeException("Commande trouvee, mais elle n'est pas eligible pour cette action.");
        }

        if ($operation->orders()->where('orders.id', $order->id)->exists()) {
            throw new RuntimeException('Cette commande est deja scannee dans cette operation.');
        }

        if ($this->orderAlreadyInOpenOperation($integration, $type, $order)) {
            throw new RuntimeException('Cette commande est deja presente dans une operation ouverte du meme flux.');
        }

        DB::transaction(function () use ($operation, $order, $type) {
            $capturedAt = now();
            $beforeStatus = $order->order_status;
            $beforeSubStatus = $order->sub_status;
            $beforePayment = $order->payment_status;
            $beforeIntegrationStatus = $order->integration_status;
            $beforeSnapshot = $this->orderStateSnapshot($order);
            $updates = $this->orderUpdatesForType($type, $capturedAt);
            $afterSnapshot = $this->mergedOrderStateSnapshot($beforeSnapshot, $updates);

            $operation->orders()->attach($order->id, [
                'stage_status' => $this->stageStatusForType($type),
                'scanned_by' => auth()->id(),
                'scanned_at' => $capturedAt,
                'amount' => $order->total,
                'note' => $this->encodeOperationNote($type, $beforeSnapshot, $afterSnapshot),
            ]);

            $order->update($updates);

            if ($beforeStatus !== $order->order_status || $beforeSubStatus !== $order->sub_status) {
                app(AdminNotificationService::class)->forOrderStatus(
                    $order,
                    $beforeStatus,
                    $order->order_status,
                    $order->sub_status
                );
            }

            $this->recordHistory($order, $type, $operation->id, $beforeStatus, $beforePayment, $beforeIntegrationStatus);
            $this->refreshOperationCounters($operation->fresh());
        });

        return $order->refresh();
    }

    public function closeOperation(Integration $integration, string $type, IntegrationOperation $operation): void
    {
        $this->ensureOpenOperation($integration, $type, $operation);
        $this->refreshOperationCounters($operation);

        $operation->update([
            'status' => 'closed',
            'closed_by' => auth()->id(),
            'closed_at' => now(),
        ]);
    }

    public function removeOrder(Integration $integration, string $type, IntegrationOperation $operation, Order $order): void
    {
        $this->ensureOpenOperation($integration, $type, $operation);

        $operationOrder = $operation->orders()
            ->where('orders.id', $order->id)
            ->first();

        if (!$operationOrder) {
            throw new RuntimeException("Cette commande n'est pas rattachee a cette operation.");
        }

        DB::transaction(function () use ($operation, $operationOrder, $order, $type) {
            $beforeSnapshot = $this->orderStateSnapshot($order);
            $storedNote = $this->decodeOperationNote($operationOrder->pivot?->note);
            $restoreSnapshot = $storedNote['before'] ?? [];

            if ($restoreSnapshot !== []) {
                $order->update($this->restorePayloadFromSnapshot($restoreSnapshot));
            }

            $order->refresh();
            $afterSnapshot = $this->orderStateSnapshot($order);

            if (($beforeSnapshot['order_status'] ?? null) !== ($afterSnapshot['order_status'] ?? null)
                || ($beforeSnapshot['sub_status'] ?? null) !== ($afterSnapshot['sub_status'] ?? null)) {
                app(AdminNotificationService::class)->forOrderStatus(
                    $order,
                    $beforeSnapshot['order_status'] ?? null,
                    $afterSnapshot['order_status'] ?? null,
                    $afterSnapshot['sub_status'] ?? null
                );
            }

            $operation->orders()->detach($order->id);
            $this->recordRemovalHistory($order, $type, $operation->id, $beforeSnapshot, $afterSnapshot);
            $this->refreshOperationCounters($operation->fresh());
        });
    }

    public function loadOperationDetails(IntegrationOperation $operation): IntegrationOperation
    {
        $operation->load([
            'integration.depots',
            'openedBy',
            'closedBy',
            'orders.shipper',
            'orders' => fn ($query) => $query
                ->orderByDesc('integration_operation_order.scanned_at')
                ->orderByDesc('orders.updated_at')
                ->orderByDesc('orders.id'),
        ]);

        return $operation;
    }

    public function eligibleOrders(Integration $integration, string $type): Builder
    {
        $query = Order::query()->where('integration_id', $integration->id);

        if ($integration->requires_barcode) {
            $query->whereNotNull('integration_barcode')
                ->where('integration_barcode', '!=', '');
        }

        return match ($type) {
            'send' => $query
                ->whereIn('order_status', $this->allowedValues($integration->send_allowed_statuses, [IntegrationCatalogService::STATUS_IN_DEPOT]))
                ->whereIn('payment_status', $this->allowedValues($integration->send_allowed_payment_statuses, [IntegrationCatalogService::PAYMENT_UNPAID])),
            'receive' => $query
                ->whereIn('order_status', $this->allowedValues($integration->receive_allowed_statuses, [IntegrationCatalogService::STATUS_INTER_RETURN]))
                ->where(function (Builder $statusQuery) {
                    $statusQuery
                        ->whereIn('integration_status', ['sent', 'returned_external'])
                        ->orWhereNull('integration_status');
                }),
            'payment' => $query
                ->where('order_status', IntegrationCatalogService::STATUS_DELIVERED)
                ->whereIn(
                    'payment_status',
                    $this->allowedValues(
                        $integration->payment_allowed_statuses,
                        [IntegrationCatalogService::PAYMENT_UNPAID, 'En attente']
                    )
                )
                ->where(function (Builder $paymentQuery) {
                    $paymentQuery
                        ->whereNull('integration_payment_confirmed_at')
                        ->where(function (Builder $statusQuery) {
                            $statusQuery
                                ->whereNull('integration_status')
                                ->orWhereNotIn('integration_status', $this->paymentConfirmationStatuses());
                        });
                }),
        };
    }

    public function calculateOperation(IntegrationOperation $operation): void
    {
        $operation = $this->loadOperationDetails($operation);
        $stats = $this->operationStats($operation);

        $orders = max((int) $stats['orders'], 1);
        $paymentRate = round(((int) $stats['paid'] / $orders) * 100, 1);
        $deliveryRate = round(((int) $stats['delivered'] / $orders) * 100, 1);
        $avgOrderValue = $stats['orders'] > 0
            ? round((float) $stats['total_amount'] / (int) $stats['orders'], 2)
            : 0;

        $deliveredAmount = (float) $operation->orders
            ->where('order_status', IntegrationCatalogService::STATUS_DELIVERED)
            ->sum('total');

        $operation->update([
            'orders_count' => $stats['orders'],
            'paid_count' => $stats['paid'],
            'delivered_count' => $stats['delivered'],
            'returned_count' => $stats['returned'],
            'total_amount' => $stats['total_amount'],
            'summary' => [
                'payment_rate' => $paymentRate,
                'delivery_rate' => $deliveryRate,
                'delivered_amount' => $deliveredAmount,
                'avg_order_value' => $avgOrderValue,
                'calculated_at' => now()->format('d/m/Y H:i:s'),
            ],
        ]);
    }

    public function operationStats(IntegrationOperation $operation): array
    {
        $orders = $operation->orders;
        $confirmedCount = $this->confirmedPaymentCount($orders, $operation->type);

        return [
            'orders' => $orders->count(),
            'paid' => $confirmedCount,
            'pending_payment' => max($orders->count() - $confirmedCount, 0),
            'delivered' => $orders->where('order_status', IntegrationCatalogService::STATUS_DELIVERED)->count(),
            'returned' => $orders->whereIn('order_status', $this->catalog->returnStatuses())->count(),
            'total_amount' => (float) $orders->sum('total'),
        ];
    }

    public function matchOperation(Integration $integration, string $type, IntegrationOperation $operation): void
    {
        abort_unless(
            $operation->integration_id === $integration->id && $operation->type === $type,
            404
        );
    }

    public function ensureOpenOperation(Integration $integration, string $type, IntegrationOperation $operation): void
    {
        $this->matchOperation($integration, $type, $operation);

        abort_if($operation->status === 'closed', 403, 'Operation cloturee.');
    }

    private function allowedValues(?array $configured, array $fallback): array
    {
        $values = collect($configured ?: $fallback)
            ->merge($fallback)
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $values ?: $fallback;
    }

    private function orderUpdatesForType(string $type, ?Carbon $capturedAt = null): array
    {
        $capturedAt ??= now();

        return match ($type) {
            'send' => [
                'order_status' => IntegrationCatalogService::STATUS_IN_DELIVERY,
                'integration_status' => 'sent',
                'integration_sent_at' => $capturedAt,
            ],
            'receive' => [
                'order_status' => IntegrationCatalogService::STATUS_RETURN_RECEIVED,
                'sub_status' => 'Recu depot integration',
                'integration_status' => 'received',
                'integration_received_at' => $capturedAt,
            ],
            'payment' => [
                'integration_status' => 'payment_confirmed',
                'integration_payment_confirmed_at' => $capturedAt,
            ],
        };
    }

    private function orderAlreadyInOpenOperation(Integration $integration, string $type, Order $order): bool
    {
        return IntegrationOperation::query()
            ->where('integration_id', $integration->id)
            ->where('type', $type)
            ->where('status', 'open')
            ->whereHas('orders', fn (Builder $query) => $query->where('orders.id', $order->id))
            ->exists();
    }

    private function refreshOperationCounters(IntegrationOperation $operation): void
    {
        $orders = $operation->orders()->get();
        $confirmedCount = $this->confirmedPaymentCount($orders, $operation->type);

        $operation->update([
            'orders_count' => $orders->count(),
            'paid_count' => $confirmedCount,
            'delivered_count' => $orders->where('order_status', IntegrationCatalogService::STATUS_DELIVERED)->count(),
            'returned_count' => $orders->whereIn('order_status', $this->catalog->returnStatuses())->count(),
            'total_amount' => $orders->sum('total'),
            'summary' => [
                'payment_rate' => $orders->count() > 0
                    ? round($confirmedCount * 100 / $orders->count(), 1)
                    : 0,
                'delivery_rate' => $orders->count() > 0
                    ? round($orders->where('order_status', IntegrationCatalogService::STATUS_DELIVERED)->count() * 100 / $orders->count(), 1)
                    : 0,
                'generated_at' => Carbon::now()->toDateTimeString(),
            ],
        ]);
    }

    private function recordHistory(
        Order $order,
        string $type,
        int $operationId,
        ?string $beforeStatus,
        ?string $beforePayment,
        ?string $beforeIntegrationStatus
    ): void {
        $fieldChanges = [
            [
                'label' => 'Statut integration',
                'old' => $beforeIntegrationStatus,
                'new' => $order->integration_status,
            ],
        ];

        if ($beforeStatus !== $order->order_status) {
            $fieldChanges[] = [
                'label' => 'Statut',
                'old' => $beforeStatus,
                'new' => $order->order_status,
            ];
        }

        if ($type === 'payment') {
            $fieldChanges[] = [
                'label' => 'Paiement partenaire',
                'old' => $beforeIntegrationStatus === 'payment_confirmed' ? 'Confirme' : 'En attente',
                'new' => 'Confirme',
            ];
        } elseif ($beforePayment !== $order->payment_status) {
            $fieldChanges[] = [
                'label' => 'Paiement',
                'old' => $beforePayment,
                'new' => $order->payment_status,
            ];
        }

        $order->histories()->create([
            'actor_id' => auth()->id(),
            'action' => 'integration_' . $type,
            'title' => match ($type) {
                'send' => 'Envoi integration',
                'receive' => 'Reception integration',
                'payment' => 'Paiement integration',
            },
            'description' => match ($type) {
                'send' => "Commande envoyee via integration dans l'operation #{$operationId}. Ancien statut: {$beforeStatus}.",
                'receive' => "Commande recue depuis l'integration dans l'operation #{$operationId}. Ancien statut: {$beforeStatus}.",
                'payment' => "Paiement partenaire confirme via integration dans l'operation #{$operationId}. Le statut paiement client reste {$beforePayment}.",
            },
            'field_changes' => $fieldChanges,
        ]);
    }

    private function stageStatusForType(string $type): string
    {
        return $type === 'payment' ? 'payment_confirmed' : $type;
    }

    private function paymentConfirmationStatuses(): array
    {
        return ['payment_confirmed', 'paid'];
    }

    private function confirmedPaymentCount(Collection $orders, string $type): int
    {
        if ($type !== 'payment') {
            return $orders->where('payment_status', IntegrationCatalogService::PAYMENT_PAID)->count();
        }

        return $orders
            ->filter(fn (Order $order) => $this->hasPartnerPaymentConfirmation($order))
            ->count();
    }

    private function hasPartnerPaymentConfirmation(Order $order): bool
    {
        return $order->integration_payment_confirmed_at !== null
            || in_array((string) $order->integration_status, $this->paymentConfirmationStatuses(), true);
    }

    private function orderStateSnapshot(Order $order): array
    {
        return [
            'order_status' => $order->order_status,
            'sub_status' => $order->sub_status,
            'payment_status' => $order->payment_status,
            'integration_status' => $order->integration_status,
            'integration_sent_at' => optional($order->integration_sent_at)?->toDateTimeString(),
            'integration_received_at' => optional($order->integration_received_at)?->toDateTimeString(),
            'integration_payment_confirmed_at' => optional($order->integration_payment_confirmed_at)?->toDateTimeString(),
        ];
    }

    private function mergedOrderStateSnapshot(array $snapshot, array $updates): array
    {
        foreach ($updates as $field => $value) {
            if (array_key_exists($field, $snapshot)) {
                $snapshot[$field] = $this->normalizeSnapshotValue($value);
            }
        }

        return $snapshot;
    }

    private function normalizeSnapshotValue(mixed $value): mixed
    {
        if ($value instanceof Carbon) {
            return $value->toDateTimeString();
        }

        return $value;
    }

    private function encodeOperationNote(string $type, array $before, array $after): string
    {
        return (string) json_encode([
            'workflow' => 'integration_operation',
            'type' => $type,
            'before' => $before,
            'after' => $after,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function decodeOperationNote(?string $note): array
    {
        if (!$note) {
            return [];
        }

        $decoded = json_decode($note, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function restorePayloadFromSnapshot(array $snapshot): array
    {
        return [
            'order_status' => $snapshot['order_status'] ?? null,
            'sub_status' => $snapshot['sub_status'] ?? null,
            'payment_status' => $snapshot['payment_status'] ?? null,
            'integration_status' => $snapshot['integration_status'] ?? null,
            'integration_sent_at' => $snapshot['integration_sent_at'] ?? null,
            'integration_received_at' => $snapshot['integration_received_at'] ?? null,
            'integration_payment_confirmed_at' => $snapshot['integration_payment_confirmed_at'] ?? null,
        ];
    }

    private function recordRemovalHistory(
        Order $order,
        string $type,
        int $operationId,
        array $beforeSnapshot,
        array $afterSnapshot
    ): void {
        $fieldChanges = collect([
            'order_status' => 'Statut',
            'sub_status' => 'Sous-statut',
            'payment_status' => 'Paiement',
            'integration_status' => 'Statut integration',
        ])->map(function (string $label, string $field) use ($beforeSnapshot, $afterSnapshot) {
            if (($beforeSnapshot[$field] ?? null) === ($afterSnapshot[$field] ?? null)) {
                return null;
            }

            return [
                'label' => $label,
                'old' => $beforeSnapshot[$field] ?? null,
                'new' => $afterSnapshot[$field] ?? null,
            ];
        })->filter()->values()->all();

        $order->histories()->create([
            'actor_id' => auth()->id(),
            'action' => 'integration_' . $type . '_removed',
            'title' => match ($type) {
                'send' => 'Commande retiree du lot integration',
                'receive' => 'Reception integration annulee',
                'payment' => 'Confirmation partenaire annulee',
            },
            'description' => match ($type) {
                'send' => "Commande retiree de l'operation d'envoi #{$operationId}. L'etat precedent a ete restaure.",
                'receive' => "Commande retiree de l'operation de reception #{$operationId}. L'etat precedent a ete restaure.",
                'payment' => "Commande retiree de l'operation de paiement #{$operationId}. La confirmation partenaire a ete annulee.",
            },
            'field_changes' => $fieldChanges,
        ]);
    }
}
