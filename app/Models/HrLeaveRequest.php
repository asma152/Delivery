<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrLeaveRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'status',
        'start_date',
        'end_date',
        'days_count',
        'working_days_count',
        'deducted_days_count',
        'coefficient',
        'half_day',
        'reason',
        'approved_by',
        'approved_at',
        'notes',
        'created_by',
        'replacement_user_id',
        'attachment_path',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'approved_at' => 'datetime',
        'days_count' => 'decimal:1',
        'working_days_count' => 'decimal:1',
        'deducted_days_count' => 'decimal:1',
        'coefficient' => 'decimal:2',
        'half_day' => 'boolean',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function replacement(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replacement_user_id');
    }
}