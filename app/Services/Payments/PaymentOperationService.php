<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\OrderHistory;
use App\Models\PaymentOperation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PaymentOperationService
{
    public function eligibleOrders(?int $shipperId = null): Builder
    {
        return Order::query()
            ->with('shipper:id,name,email,phone,delivered_rate,returned_rate,tax_rate,shipper_extra_fee')
            ->whereNotNull('shipper_id')
            ->where('is_walk_in', false)
            ->where('order_status', 'Livré')
            ->whereIn('payment_status', ['Non payé', 'En attente'])
            ->whereDoesntHave('paymentOperations', function ($query) {
                $query->whereIn('payment_operations.status', ['open']);
            })
            ->when($shipperId, fn ($query) => $query->where('shipper_id', $shipperId));
    }

    public function shippers(): EloquentCollection
    {
        return User::query()
            ->whereHas('shipperOrders', function ($query) {
                $query->where('order_status', 'Livré')
                    ->where('is_walk_in', false)
                    ->whereIn('payment_status', ['Non payé', 'En attente'])
                    ->whereDoesntHave('paymentOperations', function ($paymentQuery) {
                        $paymentQuery->whereIn('payment_operations.status', ['open']);
                    });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone']);
    }

    /**
     * Source officielle de calcul Finance.
     * Les montants sont figés dans order_payment_operation au moment de la création du lot.
     */
    public function summary($orders, ?User $shipper = null, float $stampFee = 0.0): array
    {
        $ordersCount = 0;
        $total = 0.0;
        $deliveryFees = 0.0;
        $returnFees = 0.0;
        $sourceWithholding = 0.0;

        foreach ($orders as $order) {
            $ordersCount++;

            $orderShipper = $shipper ?? $order->shipper;
            $amount = (float) ($order->total ?? 0);
            $deliveryFee = (float) ($order->shipper_delivered_rate ?? $orderShipper?->delivered_rate ?? 0);
            $returnFee = 0.0;
            $source = (float) ($order->shipper_tax_rate ?? $orderShipper?->tax_rate ?? 0);

            $total += $amount;
            $deliveryFees += $deliveryFee;
            $returnFees += $returnFee;
            $sourceWithholding += $source;
        }

        $extraFee = (float) ($shipper?->shipper_extra_fee ?? 0);
        $totalFees = $deliveryFees + $returnFees + $sourceWithholding + $extraFee + $stampFee;
        $shipperPayment = max(0, $total - $totalFees);

        return [
            'orders_count' => $ordersCount,
            'total_amount' => round($total, 3),
            'delivery_fees' => round($deliveryFees, 3),
            'return_fees' => round($returnFees, 3),
            'source_withholding' => round($sourceWithholding, 3),
            'extra_fee' => round($extraFee, 3),
            'stamp_fee' => round($stampFee, 3),
            'total_fees' => round($totalFees, 3),
            'shipper_payment' => round($shipperPayment, 3),
        ];
    }

    public function create(int $shipperId, array $orderIds, ?string $notes = null): PaymentOperation
    {
        $shipper = User::findOrFail($shipperId);
        $orders = $this->resolveEligibleOrders($shipperId, $orderIds);
        $stampFee = 0.0; // Ne pas soustraire automatiquement 1 DT si aucun vrai timbre n'est saisi.

        return DB::transaction(function () use ($shipper, $orders, $notes, $stampFee) {
            $summary = $this->summary($orders, $shipper, $stampFee);

            $operation = PaymentOperation::create([
                'status' => 'open',
                'shipper_id' => $shipper->id,
                'shipper_name' => $shipper->name,
                'opened_by' => auth()->id(),
                'opened_at' => now(),
                'orders_count' => $summary['orders_count'],
                'total_amount' => $summary['total_amount'],
                'delivery_fees' => $summary['delivery_fees'],
                'return_fees' => $summary['return_fees'],
                'source_withholding' => $summary['source_withholding'],
                'shipper_payment' => $summary['shipper_payment'],
                'summary' => [
                    ...$summary,
                    'opened_at' => now()->format('d/m/Y H:i:s'),
                    'source' => 'finance_admin',
                ],
                'notes' => $notes,
            ]);

            foreach ($orders as $order) {
                $deliveryFee = (float) ($order->shipper_delivered_rate ?? $shipper->delivered_rate ?? 0);
                $returnFee = 0.0;
                $source = (float) ($order->shipper_tax_rate ?? $shipper->tax_rate ?? 0);
                $amount = (float) $order->total;
                $net = max(0, $amount - $deliveryFee - $returnFee - $source);

                $operation->orders()->attach($order->id, [
                    'amount' => $amount,
                    'delivery_fee' => $deliveryFee,
                    'return_fee' => $returnFee,
                    'source_withholding' => $source,
                    'net_amount' => $net,
                ]);

                $oldPayment = $order->payment_status;

                $order->update([
                    'payment_status' => 'En attente',
                ]);

                OrderHistory::create([
                    'order_id' => $order->id,
                    'actor_id' => auth()->id(),
                    'action' => 'payment_opened',
                    'title' => 'Commande ajoutée à une opération paiement',
                    'description' => 'Commande ajoutée à l’opération paiement #' . $operation->id . '.',
                    'field_changes' => [
                        'payment_status' => [
                            'old' => $oldPayment,
                            'new' => 'En attente',
                        ],
                        'payment_operation_id' => [
                            'old' => null,
                            'new' => $operation->id,
                        ],
                    ],
                ]);
            }

            return $operation->fresh(['shipper', 'orders']);
        });
    }

    public function reopen(PaymentOperation $operation): void
    {
        if ($operation->status === 'open') {
            throw new RuntimeException('Cette opération paiement est déjà ouverte.');
        }

        DB::transaction(function () use ($operation) {
            $operation->load('orders');

            foreach ($operation->orders as $order) {
                $oldPayment = $order->payment_status;

                $order->update([
                    'payment_status' => 'En attente',
                ]);

                OrderHistory::create([
                    'order_id' => $order->id,
                    'actor_id' => auth()->id(),
                    'action' => 'payment_reopened',
                    'title' => 'Paiement rouvert',
                    'description' => 'Paiement repassé en attente suite à la réouverture de l’opération #' . $operation->id . '.',
                    'field_changes' => [
                        'payment_status' => [
                            'old' => $oldPayment,
                            'new' => 'En attente',
                        ],
                    ],
                ]);
            }

            $operation->update([
                'status' => 'open',
                'closed_by' => null,
                'closed_at' => null,
                'shipper_accepted_by' => null,
                'shipper_accepted_at' => null,
                'paid_at' => null,
                'validated_by' => null,
                'validated_at' => null,
                'summary' => [
                    ...((array) $operation->summary),
                    'reopened_at' => now()->format('d/m/Y H:i:s'),
                ],
            ]);
        });
    }

    /**
     * Validation Finance officielle : c'est ici que les commandes deviennent Payées.
     */
    public function close(PaymentOperation $operation): void
    {
        if ($operation->status !== 'open') {
            throw new RuntimeException('Seules les opérations paiement ouvertes peuvent être fermées.');
        }

        DB::transaction(function () use ($operation) {
            $operation->load(['orders', 'shipper']);

            $summary = $operation->financialSummary($operation->shipper);

            foreach ($operation->orders as $order) {
                $oldPayment = $order->payment_status;

                $order->update([
                    'payment_status' => 'Payé',
                ]);

                OrderHistory::create([
                    'order_id' => $order->id,
                    'actor_id' => auth()->id(),
                    'action' => 'payment_confirmed',
                    'title' => 'Paiement confirmé par Finance',
                    'description' => 'Commande confirmée comme payée dans l’opération #' . $operation->id . '.',
                    'field_changes' => [
                        'payment_status' => [
                            'old' => $oldPayment,
                            'new' => 'Payé',
                        ],
                    ],
                ]);
            }

            $operation->update([
                'status' => 'closed',
                'closed_by' => auth()->id(),
                'closed_at' => now(),
                'paid_at' => now(),
                'validated_by' => auth()->id(),
                'validated_at' => now(),
                'orders_count' => $summary['orders_count'],
                'total_amount' => $summary['total_amount'],
                'delivery_fees' => $summary['delivery_fees'],
                'return_fees' => $summary['return_fees'],
                'source_withholding' => $summary['source_withholding'],
                'shipper_payment' => $summary['shipper_payment'],
                'summary' => [
                    ...((array) $operation->summary),
                    ...$summary,
                    'closed_at' => now()->format('d/m/Y H:i:s'),
                    'paid_at' => now()->format('d/m/Y H:i:s'),
                    'source' => 'finance_admin',
                ],
            ]);
        });
    }

    /**
     * Accusé de réception expéditeur.
     * Ne recalcule rien et ne modifie pas les montants Finance.
     */
    public function acceptByShipper(PaymentOperation $operation, User $shipper): PaymentOperation
    {
        if ((int) $operation->shipper_id !== (int) $shipper->id) {
            throw new RuntimeException("Cet expéditeur ne peut pas accepter ce lot.");
        }

        if ($operation->shipper_accepted_at !== null) {
            throw new RuntimeException('Ce lot paiement a déjà été accepté.');
        }

        DB::transaction(function () use ($operation) {
            $operation->update([
                'shipper_accepted_by' => auth()->id(),
                'shipper_accepted_at' => now(),
                'summary' => [
                    ...((array) $operation->summary),
                    'shipper_accepted_at' => now()->format('d/m/Y H:i:s'),
                ],
            ]);
        });

        return $operation->fresh(['shipper', 'openedBy', 'closedBy', 'acceptedBy', 'orders']);
    }

    private function resolveEligibleOrders(int $shipperId, array $orderIds): EloquentCollection
    {
        $normalizedIds = collect($orderIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        $orders = $this->eligibleOrders($shipperId)
            ->whereIn('id', $normalizedIds)
            ->get();

        if ($orders->isEmpty()) {
            throw new RuntimeException('Aucune commande éligible sélectionnée.');
        }

        if ($orders->count() !== $normalizedIds->count()) {
            throw new RuntimeException('Certaines commandes ne sont plus éligibles pour cette opération paiement.');
        }

        return $orders;
    }
}
