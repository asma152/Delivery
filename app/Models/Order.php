<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_name',
        'phone',
        'city',
        'locality',
        'address',
        'payment_status',
        'payment_method',
        'total',
        'order_status',
        'sub_status',
        'sender',
        'shipper_id',
        'is_walk_in',
        'current_depot',
        'items_count',
        'quantity',
        'package_count',
        'content',
        'notes',
        'private_note',
        'external_barcode',
        'allow_open',
        'fragile',
        'is_exchange',
        'shipper_delivered_rate',
        'shipper_returned_rate',
        'shipper_tax_rate',
        'integration_name',
        'integration_barcode',
        'integration_delivered_rate',
        'integration_returned_rate',
        'tracking_enabled',
        'resend_requested_at',
        'integration_id',
        'integration_status',
        'integration_sent_at',
        'integration_received_at',
        'integration_payment_confirmed_at',
        'exchange_source_order_id',
        'latitude',
        'longitude',
        'inventory_status',
        'inventory_notes',
        'inventory_updated_at',
        'inventory_updated_by',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'shipper_delivered_rate' => 'decimal:2',
        'shipper_returned_rate' => 'decimal:2',
        'shipper_tax_rate' => 'decimal:2',
        'integration_delivered_rate' => 'decimal:2',
        'integration_returned_rate' => 'decimal:2',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'is_exchange' => 'boolean',
        'is_walk_in' => 'boolean',
        'allow_open' => 'boolean',
        'fragile' => 'boolean',
        'tracking_enabled' => 'boolean',
        'resend_requested_at' => 'datetime',
        'integration_sent_at' => 'datetime',
        'integration_received_at' => 'datetime',
        'integration_payment_confirmed_at' => 'datetime',
    ];

    public function shipper(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shipper_id');
    }

    public function integration(): BelongsTo
    {
        return $this->belongsTo(Integration::class, 'integration_id');
    }

    public function exchangeSource(): BelongsTo
    {
        return $this->belongsTo(self::class, 'exchange_source_order_id');
    }

    public function exchangeChildren(): HasMany
    {
        return $this->hasMany(self::class, 'exchange_source_order_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderHistory::class)
            ->latest('created_at')
            ->latest('id');
    }

    public function runsheets(): BelongsToMany
    {
        return $this->belongsToMany(Runsheet::class, 'order_runsheet')
            ->withTimestamps();
    }

    public function returnOperations(): BelongsToMany
    {
        return $this->belongsToMany(ReturnOperation::class, 'order_return_operation')
            ->withTimestamps();
    }

    public function paymentOperations(): BelongsToMany
    {
        return $this->belongsToMany(PaymentOperation::class, 'order_payment_operation')
            ->withPivot(['amount', 'delivery_fee', 'return_fee', 'source_withholding', 'net_amount'])
            ->withTimestamps();
    }

    public function integrationOperations(): BelongsToMany
    {
        return $this->belongsToMany(IntegrationOperation::class, 'integration_operation_order')
            ->withPivot(['stage_status', 'scanned_by', 'scanned_at', 'amount', 'note'])
            ->withTimestamps();
    }

    public function transferManifests(): BelongsToMany
    {
        return $this->belongsToMany(TransferManifest::class, 'order_transfer_manifest')
            ->withPivot(['added_by', 'scanned_by', 'scanned_at', 'status'])
            ->withTimestamps();
    }

    public function transferLoadings(): BelongsToMany
    {
        return $this->belongsToMany(TransferLoading::class, 'transfer_loading_order')
            ->withPivot(['loaded_by', 'loaded_at', 'unloaded_by', 'unloaded_at', 'status'])
            ->withTimestamps();
    }

    public function transferDiscrepancies(): HasMany
    {
        return $this->hasMany(TransferDiscrepancy::class)
            ->latest('detected_at')
            ->latest('id');
    }
}
