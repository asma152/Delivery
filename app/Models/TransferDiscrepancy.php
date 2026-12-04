<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class TransferDiscrepancy extends Model
{
    use HasFactory;
    protected $fillable = ['order_id','transfer_manifest_id','transfer_loading_id','transfer_scan_session_id','transfer_scan_event_id','discrepancy_type','voyage_number','driver_name','last_position','investigation_status','notes','detected_at','resolved_at','resolved_by'];
    protected $casts = ['detected_at'=>'datetime','resolved_at'=>'datetime'];
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function manifest(): BelongsTo { return $this->belongsTo(TransferManifest::class, 'transfer_manifest_id'); }
    public function loading(): BelongsTo { return $this->belongsTo(TransferLoading::class, 'transfer_loading_id'); }
    public function scanSession(): BelongsTo { return $this->belongsTo(TransferScanSession::class, 'transfer_scan_session_id'); }
    public function scanEvent(): BelongsTo { return $this->belongsTo(TransferScanEvent::class, 'transfer_scan_event_id'); }
    public function resolver(): BelongsTo { return $this->belongsTo(User::class, 'resolved_by'); }
}
