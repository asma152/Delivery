<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_payroll_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('base_salary', 12, 2)->default(0);
            $table->decimal('transport_allowance', 12, 2)->default(0);
            $table->decimal('attendance_bonus', 12, 2)->default(0);
            $table->decimal('monthly_leave_accrual_rate', 5, 2)->default(1.75);
            $table->decimal('delivery_rate', 12, 2)->default(0);
            $table->string('payment_mode', 40)->default('virement');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('user_id');
            $table->index(['payment_mode']);
        });

        $users = DB::table('users')
            ->whereNotIn('role', ['shipper', 'expediteur'])
            ->get(['id', 'net_salary', 'delivered_rate', 'created_by']);

        foreach ($users as $user) {
            DB::table('hr_payroll_profiles')->insert([
                'user_id' => $user->id,
                'base_salary' => (float) ($user->net_salary ?? 0),
                'transport_allowance' => 0,
                'attendance_bonus' => 0,
                'monthly_leave_accrual_rate' => 1.75,
                'delivery_rate' => (float) ($user->delivered_rate ?? 0),
                'payment_mode' => 'virement',
                'notes' => 'Profil salaire initialise automatiquement.',
                'created_by' => $user->created_by,
                'updated_by' => $user->created_by,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_payroll_profiles');
    }
};
