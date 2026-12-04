<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_payroll_slips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('reference')->unique();
            $table->date('period_month');
            $table->string('status', 40)->default('draft');
            $table->decimal('base_salary', 12, 2)->default(0);
            $table->decimal('net_reference_salary', 12, 2)->default(0);
            $table->decimal('delivery_rate', 12, 2)->default(0);
            $table->unsignedInteger('delivered_orders_count')->default(0);
            $table->unsignedInteger('worked_runsheets_count')->default(0);
            $table->decimal('delivery_bonus', 12, 2)->default(0);
            $table->decimal('transport_allowance', 12, 2)->default(0);
            $table->decimal('attendance_bonus', 12, 2)->default(0);
            $table->decimal('bonus_total', 12, 2)->default(0);
            $table->decimal('allowance_total', 12, 2)->default(0);
            $table->decimal('advance_total', 12, 2)->default(0);
            $table->decimal('loan_total', 12, 2)->default(0);
            $table->decimal('penalty_total', 12, 2)->default(0);
            $table->decimal('shortage_total', 12, 2)->default(0);
            $table->decimal('gross_salary', 12, 2)->default(0);
            $table->decimal('net_salary', 12, 2)->default(0);
            $table->json('adjustments_breakdown')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'period_month']);
            $table->index(['status', 'period_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_payroll_slips');
    }
};
