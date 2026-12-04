<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class TransferScanSession extends Model
{
    use HasFactory;
    protected $fillable = ['number','transfer_manifest_id','origin_depot_id','destination_depot_id','destination_name','status','target_parcels','scanned_parcels','error_count','opened_by','closed_by','opened_at','closed_at'];
    protected $casts = ['opened_at'=>'datetime','closed_at'=>'datetime','target_parcels'=>'integer','scanned_parcels'=>'integer','error_count'=>'integer'];
    public function manifest(): BelongsTo { return $this->belongsTo(TransferManifest::class, 'transfer_manifest_id'); }
    public function originDepot(): BelongsTo { return $this->belongsTo(Depot::class, 'origin_depot_id'); }
    public function destinationDepot(): BelongsTo { return $this->belongsTo(Depot::class, 'destination_depot_id'); }
    public function opener(): BelongsTo { return $this->belongsTo(User::class, 'opened_by'); }
    public function closer(): BelongsTo { return $this->belongsTo(User::class, 'closed_by'); }
    public function events(): HasMany { return $this->hasMany(TransferScanEvent::class, 'transfer_scan_session_id')->latest('scanned_at')->latest('id'); }
    public function discrepancies(): HasMany { return $this->hasMany(TransferDiscrepancy::class, 'transfer_scan_session_id')->latest('detected_at')->latest('id'); }
}
