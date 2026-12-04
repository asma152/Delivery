<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrPayrollSlip extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'reference',
        'period_month',
        'status',
        'base_salary',
        'net_reference_salary',
        'delivery_rate',
        'delivered_orders_count',
        'returned_orders_count',
        'cancelled_orders_count',
        'worked_runsheets_count',
        'delivery_bonus',
        'delivery_target',
        'target_bonus',
        'return_rate',
        'return_penalty_total',
        'late_penalty_total',
        'overtime_total',
        'transport_allowance',
        'attendance_bonus',
        'meal_allowance',
        'phone_allowance',
        'performance_bonus',
        'fuel_allowance',
        'distance_km',
        'cash_collected_total',
        'presence_days',
        'absence_days',
        'bonus_total',
        'allowance_total',
        'advance_total',
        'loan_total',
        'penalty_total',
        'shortage_total',
        'gross_salary',
        'cnss_employee_rate',
        'cnss_employee_amount',
        'cnss_employer_rate',
        'cnss_employer_amount',
        'professional_expense_amount',
        'family_deduction_amount',
        'taxable_gross',
        'irpp_amount',
        'net_taxable',
        'activity_breakdown',
        'net_salary',
        'adjustments_breakdown',
        'notes',
        'generated_by',
        'validated_by',
        'paid_at',
    ];

    protected $casts = [
        'period_month' => 'date',
        'base_salary' => 'decimal:2',
        'net_reference_salary' => 'decimal:2',
        'delivery_rate' => 'decimal:2',
        'delivery_bonus' => 'decimal:2',
        'target_bonus' => 'decimal:2',
        'return_rate' => 'decimal:2',
        'return_penalty_total' => 'decimal:2',
        'late_penalty_total' => 'decimal:2',
        'overtime_total' => 'decimal:2',
        'transport_allowance' => 'decimal:2',
        'attendance_bonus' => 'decimal:2',
        'meal_allowance' => 'decimal:2',
        'phone_allowance' => 'decimal:2',
        'performance_bonus' => 'decimal:2',
        'fuel_allowance' => 'decimal:2',
        'distance_km' => 'decimal:2',
        'cash_collected_total' => 'decimal:2',
        'presence_days' => 'decimal:2',
        'absence_days' => 'decimal:2',
        'bonus_total' => 'decimal:2',
        'allowance_total' => 'decimal:2',
        'advance_total' => 'decimal:2',
        'loan_total' => 'decimal:2',
        'penalty_total' => 'decimal:2',
        'shortage_total' => 'decimal:2',
        'gross_salary' => 'decimal:2',
        'cnss_employee_rate' => 'decimal:2',
        'cnss_employee_amount' => 'decimal:2',
        'cnss_employer_rate' => 'decimal:2',
        'cnss_employer_amount' => 'decimal:2',
        'professional_expense_amount' => 'decimal:2',
        'family_deduction_amount' => 'decimal:2',
        'taxable_gross' => 'decimal:2',
        'irpp_amount' => 'decimal:2',
        'net_taxable' => 'decimal:2',
        'activity_breakdown' => 'array',
        'net_salary' => 'decimal:2',
        'adjustments_breakdown' => 'array',
        'paid_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
