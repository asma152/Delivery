<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepotCashEntry extends Model
{
    protected $fillable = [
        'cash_register_id', 'driver_id', 'parcels_count',
        'expected_amount', 'walk_in_amount', 'walk_in_count',
        'received_amount', 'difference', 'status',
        'notes', 'recorded_by', 'recorded_at',
    ];

    protected $casts = [
        'expected_amount' => 'decimal:2',
        'walk_in_amount'  => 'decimal:2',
        'walk_in_count'   => 'integer',
        'received_amount' => 'decimal:2',
        'difference'      => 'decimal:2',
        'recorded_at'     => 'datetime',
    ];

    /**
     * Montant des colis expéditeur normaux = expected - walk_in
     */
    public function getShipperAmountAttribute(): float
    {
        return max(0.0, (float) $this->expected_amount - (float) $this->walk_in_amount);
    }

    /**
     * Nombre de colis expéditeur = total - walk_in
     */
    public function getShipperCountAttribute(): int
    {
        return max(0, (int) $this->parcels_count - (int) $this->walk_in_count);
    }

    public function register(): BelongsTo
    {
        return $this->belongsTo(DepotCashRegister::class, 'cash_register_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'complete' => 'Complet',
            'missing' => 'Manque',
            default => 'En attente',
        };
    }

    public function getInitialsAttribute(): string
    {
        $name = $this->driver?->name ?? '?';
        $parts = explode(' ', trim($name));
        return strtoupper(mb_substr($parts[0] ?? '?', 0, 1) . mb_substr($parts[1] ?? '', 0, 1));
    }
}
