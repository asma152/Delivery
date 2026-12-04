<?php

namespace App\Services\Returns;

use App\Models\Order;
use App\Models\OrderHistory;
use App\Models\ReturnOperation;
use App\Models\User;
use App\Services\Notifications\AdminNotificationService;
use App\Support\Roles\RoleCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReturnWorkflowService
{
    public function create(array $validated): ReturnOperation
    {
        $shipper = $this->shipperQuery()->find($validated['shipper_id']);

        if (!$shipper) {
            throw new RuntimeException('L\'expéditeur sélectionné n\'est pas disponible.');
        }

        $eligibleOrders = $this->eligibleOrdersQuery($shipper->id)
            ->whereIn('id', $validated['order_ids'])
            ->get();

        if ($eligibleOrders->count() !== count($validated['order_ids'])) {
            throw new RuntimeException('Certaines commandes ne sont plus éligibles pour cette opération retour.');
        }

        return DB::transaction(function () use ($validated, $shipper, $eligibleOrders) {
            $operation = ReturnOperation::create([
                'status' => 'open',
                'shipper_id' => $shipper->id,
                'shipper_name' => $shipper->name,
                'opened_by' => auth()->id(),
                'opened_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]);

            $operation->orders()->attach($eligibleOrders->pluck('id'));

            foreach ($eligibleOrders as $order) {
                $oldStatus = $order->order_status;

                $order->update(['order_status' => 'Retour dépôt']);

                app(AdminNotificationService::class)->forOrderStatus(
                    $order,
                    $oldStatus,
                    $order->order_status,
                    $order->sub_status
                );

                $this->logOrderHistory(
                    $order,
                    'return_opened',
                    'Commande affectée à un retour',
                    sprintf(
                        'Commande rattachée à l\'opération retour #%d. Statut passé de %s à %s.',
                        $operation->id,
                        $oldStatus,
                        $order->order_status
                    ),
                    [
                        'order_status' => ['old' => $oldStatus, 'new' => $order->order_status],
                        'return_operation_id' => ['old' => null, 'new' => $operation->id],
                    ]
                );
            }

            return $operation;
        });
    }

    public function close(ReturnOperation $returnOperation): void
    {
        if ($returnOperation->status !== 'open') {
            throw new RuntimeException('Seules les opérations ouvertes peuvent être fermées.');
        }

        $returnOperation->load(['orders:id,order_status,sub_status']);

        DB::transaction(function () use ($returnOperation) {
            ReturnOperation::query()
                ->whereKey($returnOperation->id)
                ->update([
                    'status' => 'closed',
                    'closed_by' => auth()->id(),
                    'closed_at' => now(),
                ]);

            foreach ($returnOperation->orders as $order) {
                $oldStatus = $order->order_status;

                if (!in_array($order->order_status, ['Retour', 'Retour dépôt', 'Retour final'], true)) {
                    continue;
                }

                $order->update(['order_status' => 'Retour final']);

                app(AdminNotificationService::class)->forOrderStatus(
                    $order,
                    $oldStatus,
                    $order->order_status,
                    $order->sub_status
                );

                $this->logOrderHistory(
                    $order,
                    'return_closed',
                    'Retour clôturé',
                    sprintf(
                        'Opération retour #%d fermée. Statut passé de %s à %s.',
                        $returnOperation->id,
                        $oldStatus,
                        $order->order_status
                    ),
                    ['order_status' => ['old' => $oldStatus, 'new' => $order->order_status]]
                );
            }
        });
    }

    public function receive(ReturnOperation $returnOperation): void
    {
        if ($returnOperation->status === 'received') {
            throw new RuntimeException('Cette opération retour est déjà marquée comme reçue.');
        }

        $returnOperation->load(['orders:id,order_status,sub_status']);

        DB::transaction(function () use ($returnOperation) {
            $closedAt = $returnOperation->closed_at ?? now();
            $closedBy = $returnOperation->closed_by ?? auth()->id();

            ReturnOperation::query()
                ->whereKey($returnOperation->id)
                ->update([
                    'status' => 'received',
                    'closed_by' => $closedBy,
                    'closed_at' => $closedAt,
                    'received_by' => auth()->id(),
                    'received_at' => now(),
                ]);

            foreach ($returnOperation->orders as $order) {
                $oldStatus = $order->order_status;
                $order->update(['order_status' => 'Retour reçu']);

                app(AdminNotificationService::class)->forOrderStatus(
                    $order,
                    $oldStatus,
                    $order->order_status,
                    $order->sub_status
                );

                $this->logOrderHistory(
                    $order,
                    'return_received',
                    'Retour reçu au dépôt',
                    sprintf(
                        'Opération retour #%d marquée comme reçue. Statut passé de %s à %s.',
                        $returnOperation->id,
                        $oldStatus,
                        $order->order_status
                    ),
                    ['order_status' => ['old' => $oldStatus, 'new' => $order->order_status]]
                );
            }
        });
    }

    public function reopen(ReturnOperation $returnOperation): void
    {
        if ($returnOperation->status === 'open') {
            throw new RuntimeException('Cette opération retour est déjà ouverte.');
        }

        $returnOperation->load(['orders:id,order_status,sub_status']);

        DB::transaction(function () use ($returnOperation) {
            ReturnOperation::query()
                ->whereKey($returnOperation->id)
                ->update([
                    'status' => 'open',
                    'closed_by' => null,
                    'closed_at' => null,
                    'received_by' => null,
                    'received_at' => null,
                ]);

            foreach ($returnOperation->orders as $order) {
                $oldStatus = $order->order_status;

                if (!in_array($order->order_status, ['Retour final', 'Retour reçu'], true)) {
                    continue;
                }

                $order->update(['order_status' => 'Retour dépôt']);

                app(AdminNotificationService::class)->forOrderStatus(
                    $order,
                    $oldStatus,
                    $order->order_status,
                    $order->sub_status
                );

                $this->logOrderHistory(
                    $order,
                    'return_reopened',
                    'Opération retour rouverte',
                    sprintf(
                        'Opération retour #%d rouverte. Statut passé de %s à %s.',
                        $returnOperation->id,
                        $oldStatus,
                        $order->order_status
                    ),
                    ['order_status' => ['old' => $oldStatus, 'new' => $order->order_status]]
                );
            }
        });
    }

    private function shipperQuery(): Builder
    {
        return User::query()
            ->whereIn('role', RoleCatalog::shipperPortalValues())
            ->where(function ($query) {
                $query->where('status', 'active')
                    ->orWhereNull('status');
            });
    }

    private function eligibleOrdersQuery(?int $shipperId = null): Builder
    {
        $query = Order::query()
            ->whereNotNull('shipper_id')
            ->whereIn('order_status', ['Retour', 'Retour dépôt'])
            ->whereDoesntHave('returnOperations', function ($returnQuery) {
                $returnQuery->whereIn('return_operations.status', ['open', 'closed']);
            });

        if ($shipperId !== null) {
            $query->where('shipper_id', $shipperId);
        }

        return $query;
    }

    private function logOrderHistory(
        Order $order,
        string $action,
        string $title,
        string $description,
        array $fieldChanges = []
    ): void {
        OrderHistory::create([
            'order_id' => $order->id,
            'actor_id' => auth()->id(),
            'action' => $action,
            'title' => $title,
            'description' => $description,
            'field_changes' => $fieldChanges,
            'private_note' => null,
        ]);
    }
}
