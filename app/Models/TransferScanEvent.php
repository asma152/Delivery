<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class TransferScanEvent extends Model
{
    use HasFactory;
    protected $fillable = ['transfer_scan_session_id','transfer_manifest_id','order_id','scanned_value','result','error_reason','actual_destination','scanned_by','scanned_at'];
    protected $casts = ['scanned_at'=>'datetime'];
    public function session(): BelongsTo { return $this->belongsTo(TransferScanSession::class, 'transfer_scan_session_id'); }
    public function manifest(): BelongsTo { return $this->belongsTo(TransferManifest::class, 'transfer_manifest_id'); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function scanner(): BelongsTo { return $this->belongsTo(User::class, 'scanned_by'); }
}
