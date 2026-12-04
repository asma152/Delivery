<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransferLoading extends Model
{
    use HasFactory;

    protected $fillable = [
        'number','transfer_manifest_id','leg','source_depot_id','destination_depot_id','destination_name',
        'driver_name','driver_cin','truck_registration','departure_date','status','total_loaded','total_unloaded',
        'created_by','status_updated_by','departed_at','arrived_at','closed_at',
    ];

    protected $casts = [
        'departure_date' => 'date','departed_at' => 'datetime','arrived_at' => 'datetime','closed_at' => 'datetime',
        'total_loaded' => 'integer','total_unloaded' => 'integer','leg' => 'integer',
    ];

    public function manifests(): BelongsToMany
    {
        return $this->belongsToMany(TransferManifest::class, 'transfer_loading_manifest')
            ->withPivot(['leg', 'status', 'loaded_by', 'loaded_at', 'unloaded_by', 'unloaded_at'])
            ->withTimestamps();
    }

    public function manifest(): BelongsTo
    {
        return $this->belongsTo(TransferManifest::class, 'transfer_manifest_id');
    }

    public function sourceDepot(): BelongsTo { return $this->belongsTo(Depot::class, 'source_depot_id'); }
    public function destinationDepot(): BelongsTo { return $this->belongsTo(Depot::class, 'destination_depot_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function statusUpdater(): BelongsTo { return $this->belongsTo(User::class, 'status_updated_by'); }
    public function unloadEvents(): HasMany { return $this->hasMany(TransferUnloadEvent::class)->latest('scanned_at')->latest('id'); }
    public function discrepancies(): HasMany { return $this->hasMany(TransferDiscrepancy::class)->latest('detected_at')->latest('id'); }

    public function getMissingManifestsCountAttribute(): int
    {
        return max(0, (int) $this->total_loaded - (int) $this->total_unloaded);
    }
}
