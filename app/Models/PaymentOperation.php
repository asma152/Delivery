<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PaymentOperation extends Model
{
    use HasFactory;

    protected $fillable = [
        'status',
        'shipper_id',
        'shipper_name',
        'opened_by',
        'closed_by',
        'validated_by',
        'shipper_accepted_by',
        'opened_at',
        'closed_at',
        'validated_at',
        'paid_at',
        'shipper_accepted_at',
        'payment_method',
        'payment_reference',
        'payment_proof_path',
        'orders_count',
        'total_amount',
        'delivery_fees',
        'return_fees',
        'source_withholding',
        'shipper_payment',
        'summary',
        'notes',
    ];

    protected $casts = [
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
        'validated_at' => 'datetime',
        'paid_at' => 'datetime',
        'shipper_accepted_at' => 'datetime',
        'summary' => 'array',
        'total_amount' => 'decimal:2',
        'delivery_fees' => 'decimal:2',
        'return_fees' => 'decimal:2',
        'source_withholding' => 'decimal:2',
        'shipper_payment' => 'decimal:2',
    ];

    public function shipper(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shipper_id');
    }

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function acceptedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shipper_accepted_by');
    }

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'order_payment_operation')
            ->withPivot(['amount', 'delivery_fee', 'return_fee', 'source_withholding', 'net_amount'])
            ->withTimestamps();
    }

    /**
     * Montants officiels figés par Finance.
     * Cette méthode lit d'abord le pivot order_payment_operation, puis fallback sur les colonnes du lot.
     */
    public function financialSummary(?User $shipper = null): array
    {
        $orders = $this->relationLoaded('orders') ? $this->orders : $this->orders()->get();
        $shipper ??= $this->relationLoaded('shipper') ? $this->shipper : $this->shipper()->first();

        if ($orders->isEmpty()) {
            $summary = (array) $this->summary;
            $extraFee = (float) ($summary['extra_fee'] ?? 0);
            $stampFee = (float) ($summary['stamp_fee'] ?? 0);

            return [
                'orders_count' => (int) $this->orders_count,
                'total_amount' => round((float) $this->total_amount, 3),
                'delivery_fees' => round((float) $this->delivery_fees, 3),
                'return_fees' => round((float) $this->return_fees, 3),
                'source_withholding' => round((float) $this->source_withholding, 3),
                'extra_fee' => round($extraFee, 3),
                'stamp_fee' => round($stampFee, 3),
                'total_fees' => round((float) $this->delivery_fees + (float) $this->return_fees + (float) $this->source_withholding + $extraFee + $stampFee, 3),
                'shipper_payment' => round(max(0, (float) $this->shipper_payment), 3),
            ];
        }

        $totalAmount = 0.0;
        $deliveryFees = 0.0;
        $returnFees = 0.0;
        $sourceWithholding = 0.0;
        $netAmount = 0.0;

        foreach ($orders as $order) {
            $amount = (float) ($order->pivot?->amount ?? $order->total ?? 0);
            $delivery = (float) ($order->pivot?->delivery_fee ?? $order->shipper_delivered_rate ?? $shipper?->delivered_rate ?? 0);
            $return = (float) ($order->pivot?->return_fee ?? 0);
            $source = (float) ($order->pivot?->source_withholding ?? $order->shipper_tax_rate ?? $shipper?->tax_rate ?? 0);
            $net = (float) ($order->pivot?->net_amount ?? max(0, $amount - $delivery - $return - $source));

            $totalAmount += $amount;
            $deliveryFees += $delivery;
            $returnFees += $return;
            $sourceWithholding += $source;
            $netAmount += $net;
        }

        $summary = (array) $this->summary;
        $extraFee = (float) ($summary['extra_fee'] ?? 0);
        $stampFee = (float) ($summary['stamp_fee'] ?? 0);
        $shipperPayment = max(0, $netAmount - $extraFee - $stampFee);

        return [
            'orders_count' => $orders->count(),
            'total_amount' => round($totalAmount, 3),
            'delivery_fees' => round($deliveryFees, 3),
            'return_fees' => round($returnFees, 3),
            'source_withholding' => round($sourceWithholding, 3),
            'extra_fee' => round($extraFee, 3),
            'stamp_fee' => round($stampFee, 3),
            'total_fees' => round($deliveryFees + $returnFees + $sourceWithholding + $extraFee + $stampFee, 3),
            'shipper_payment' => round($shipperPayment, 3),
        ];
    }
}
