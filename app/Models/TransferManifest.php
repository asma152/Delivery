<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TransferManifest extends Model
{
    use HasFactory;

    protected $fillable = [
        'number',
        'manifest_type',
        'origin_depot_id',
        'destination_depot_id',
        'destination_name',
        'final_destination_name',
        'via_hub',
        'leg_number',
        'hub_unload_status',
        'status',
        'manifest_date',
        'target_parcels',
        'total_parcels',
        'notes',
        'bags_count',
        'created_by',
        'closed_by',
        'closed_at',
    ];

    protected $casts = [
        'manifest_date' => 'date',
        'closed_at' => 'datetime',
        'target_parcels' => 'integer',
        'total_parcels' => 'integer',
        'bags_count' => 'integer',
        'via_hub' => 'boolean',
        'leg_number' => 'integer',
    ];

    public function originDepot(): BelongsTo
    {
        return $this->belongsTo(Depot::class, 'origin_depot_id');
    }

    public function destinationDepot(): BelongsTo
    {
        return $this->belongsTo(Depot::class, 'destination_depot_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'order_transfer_manifest')
            ->withPivot(['added_by', 'scanned_by', 'scanned_at', 'status'])
            ->withTimestamps();
    }

    public function loading(): HasOne
    {
        return $this->hasOne(TransferLoading::class, 'transfer_manifest_id');
    }

    public function loadings(): BelongsToMany
    {
        return $this->belongsToMany(TransferLoading::class, 'transfer_loading_manifest')
            ->withPivot(['leg', 'status', 'loaded_by', 'loaded_at', 'unloaded_by', 'unloaded_at'])
            ->withTimestamps();
    }

    public function loadingBons(): BelongsToMany
    {
        return $this->loadings();
    }

    public function scanSessions(): HasMany
    {
        return $this->hasMany(TransferScanSession::class);
    }

    public function scanEvents(): HasMany
    {
        return $this->hasMany(TransferScanEvent::class);
    }

    public function unloadEvents(): HasMany
    {
        return $this->hasMany(TransferUnloadEvent::class);
    }

    public function discrepancies(): HasMany
    {
        return $this->hasMany(TransferDiscrepancy::class);
    }
}