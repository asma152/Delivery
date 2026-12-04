<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hr_payroll_profiles', function (Blueprint $table) {
            $table->decimal('meal_allowance', 12, 2)->default(0)->after('attendance_bonus');
            $table->decimal('phone_allowance', 12, 2)->default(0)->after('meal_allowance');
            $table->decimal('performance_bonus', 12, 2)->default(0)->after('phone_allowance');
            $table->unsignedInteger('delivery_target')->default(0)->after('delivery_rate');
            $table->decimal('target_bonus', 12, 2)->default(0)->after('delivery_target');
            $table->decimal('fuel_allowance_per_km', 12, 2)->default(0)->after('target_bonus');
            $table->decimal('return_penalty_rate', 12, 2)->default(0)->after('fuel_allowance_per_km');
        });

        Schema::table('hr_payroll_slips', function (Blueprint $table) {
            $table->unsignedInteger('returned_orders_count')->default(0)->after('delivered_orders_count');
            $table->unsignedInteger('cancelled_orders_count')->default(0)->after('returned_orders_count');
            $table->unsignedInteger('delivery_target')->default(0)->after('delivery_bonus');
            $table->decimal('target_bonus', 12, 2)->default(0)->after('delivery_target');
            $table->decimal('return_rate', 6, 2)->default(0)->after('target_bonus');
            $table->decimal('return_penalty_total', 12, 2)->default(0)->after('return_rate');
            $table->decimal('late_penalty_total', 12, 2)->default(0)->after('return_penalty_total');
            $table->decimal('overtime_total', 12, 2)->default(0)->after('late_penalty_total');
            $table->decimal('meal_allowance', 12, 2)->default(0)->after('attendance_bonus');
            $table->decimal('phone_allowance', 12, 2)->default(0)->after('meal_allowance');
            $table->decimal('performance_bonus', 12, 2)->default(0)->after('phone_allowance');
            $table->decimal('fuel_allowance', 12, 2)->default(0)->after('performance_bonus');
            $table->decimal('distance_km', 10, 2)->default(0)->after('fuel_allowance');
            $table->decimal('cash_collected_total', 12, 2)->default(0)->after('distance_km');
            $table->decimal('presence_days', 6, 2)->default(0)->after('cash_collected_total');
            $table->decimal('absence_days', 6, 2)->default(0)->after('presence_days');
            $table->decimal('cnss_employee_rate', 6, 2)->default(0)->after('gross_salary');
            $table->decimal('cnss_employee_amount', 12, 2)->default(0)->after('cnss_employee_rate');
            $table->decimal('cnss_employer_rate', 6, 2)->default(0)->after('cnss_employee_amount');
            $table->decimal('cnss_employer_amount', 12, 2)->default(0)->after('cnss_employer_rate');
            $table->decimal('professional_expense_amount', 12, 2)->default(0)->after('cnss_employer_amount');
            $table->decimal('family_deduction_amount', 12, 2)->default(0)->after('professional_expense_amount');
            $table->decimal('taxable_gross', 12, 2)->default(0)->after('family_deduction_amount');
            $table->decimal('irpp_amount', 12, 2)->default(0)->after('taxable_gross');
            $table->decimal('net_taxable', 12, 2)->default(0)->after('irpp_amount');
            $table->json('activity_breakdown')->nullable()->after('net_taxable');
        });

        Schema::create('hr_payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->date('period_month');
            $table->string('status', 40)->default('open');
            $table->json('settings')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reopened_at')->nullable();
            $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('period_month');
            $table->index(['status', 'period_month']);
        });

        $periods = DB::table('hr_payroll_slips')
            ->select('period_month')
            ->distinct()
            ->get();

        foreach ($periods as $period) {
            DB::table('hr_payroll_periods')->insert([
                'period_month' => $period->period_month,
                'status' => 'open',
                'settings' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_payroll_periods');

        Schema::table('hr_payroll_slips', function (Blueprint $table) {
            $table->dropColumn([
                'returned_orders_count',
                'cancelled_orders_count',
                'delivery_target',
                'target_bonus',
                'return_rate',
                'return_penalty_total',
                'late_penalty_total',
                'overtime_total',
                'meal_allowance',
                'phone_allowance',
                'performance_bonus',
                'fuel_allowance',
                'distance_km',
                'cash_collected_total',
                'presence_days',
                'absence_days',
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
            ]);
        });

        Schema::table('hr_payroll_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'meal_allowance',
                'phone_allowance',
                'performance_bonus',
                'delivery_target',
                'target_bonus',
                'fuel_allowance_per_km',
                'return_penalty_rate',
            ]);
        });
    }
};
