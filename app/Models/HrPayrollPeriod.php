<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrPayrollPeriod extends Model
{
    use HasFactory;

    protected $fillable = [
        'period_month',
        'status',
        'settings',
        'notes',
        'closed_at',
        'closed_by',
        'reopened_at',
        'reopened_by',
    ];

    protected $casts = [
        'period_month' => 'date',
        'settings' => 'array',
        'closed_at' => 'datetime',
        'reopened_at' => 'datetime',
    ];

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function reopener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }
}
