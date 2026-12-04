<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrPayrollProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'base_salary',
        'transport_allowance',
        'attendance_bonus',
        'meal_allowance',
        'phone_allowance',
        'performance_bonus',
        'monthly_leave_accrual_rate',
        'delivery_rate',
        'delivery_target',
        'target_bonus',
        'fuel_allowance_per_km',
        'return_penalty_rate',
        'payment_mode',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'base_salary' => 'decimal:2',
        'transport_allowance' => 'decimal:2',
        'attendance_bonus' => 'decimal:2',
        'meal_allowance' => 'decimal:2',
        'phone_allowance' => 'decimal:2',
        'performance_bonus' => 'decimal:2',
        'monthly_leave_accrual_rate' => 'decimal:2',
        'delivery_rate' => 'decimal:2',
        'delivery_target' => 'integer',
        'target_bonus' => 'decimal:2',
        'fuel_allowance_per_km' => 'decimal:2',
        'return_penalty_rate' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
