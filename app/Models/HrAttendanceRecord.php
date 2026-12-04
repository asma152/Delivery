<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrAttendanceRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'depot_id',
        'attendance_date',
        'status',
        'workflow_status',
        'scheduled_start_at',
        'check_in_at',
        'check_out_at',
        'late_minutes',
        'notes',
        'marked_by',
        'submitted_to_rh_at',
        'validated_by',
        'validated_at',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'scheduled_start_at' => 'string',
        'check_in_at' => 'string',
        'check_out_at' => 'string',
        'late_minutes' => 'integer',
        'submitted_to_rh_at' => 'datetime',
        'validated_at' => 'datetime',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function depot(): BelongsTo
    {
        return $this->belongsTo(Depot::class);
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
