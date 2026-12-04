<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DepotCashRegister extends Model
{
    protected $fillable = [
        'depot_id', 'register_date', 'status',
        'total_expected', 'total_received', 'total_missing',
        'opened_by', 'closed_by', 'opened_at', 'closed_at', 'notes',
    ];

    protected $casts = [
        'register_date' => 'date',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
        'total_expected' => 'decimal:2',
        'total_received' => 'decimal:2',
        'total_missing' => 'decimal:2',
    ];

    public function depot(): BelongsTo
    {
        return $this->belongsTo(Depot::class);
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(DepotCashEntry::class, 'cash_register_id')->with('driver:id,name,phone')->orderBy('driver_id');
    }

    public function recalculateTotals(): void
    {
        $entries = $this->entries()->get();
        $this->total_expected = $entries->sum('expected_amount');
        $this->total_received = $entries->whereNotNull('received_amount')->sum('received_amount');
        $this->total_missing = max(0, (float)$this->total_expected - (float)$this->total_received);
        $this->save();
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
}
