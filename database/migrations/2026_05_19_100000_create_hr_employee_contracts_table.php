<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_employee_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('contract_type', 40)->default('cdi');
            $table->string('status', 40)->default('active');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('salary_amount', 12, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'end_date']);
        });

        $internalUsers = DB::table('users')
            ->whereNotIn('role', ['shipper', 'expediteur'])
            ->get([
                'id',
                'role',
                'status',
                'created_by',
                'created_at',
                'activated_at',
                'deactivated_at',
                'net_salary',
            ]);

        foreach ($internalUsers as $user) {
            $startDate = $user->activated_at ?: $user->created_at ?: now();
            $contractType = in_array($user->role, ['livreur', 'livreur_prive', 'driver'], true)
                ? 'prestataire'
                : 'cdi';

            $endDate = $contractType === 'prestataire'
                ? \Illuminate\Support\Carbon::parse($startDate)->copy()->addYear()->toDateString()
                : null;

            $status = $user->status === 'inactive'
                ? 'expired'
                : ($endDate !== null && \Illuminate\Support\Carbon::parse($endDate)->lte(now()->addDays(45))
                    ? 'expiring_soon'
                    : 'active');

            DB::table('hr_employee_contracts')->insert([
                'user_id' => $user->id,
                'contract_type' => $contractType,
                'status' => $status,
                'start_date' => \Illuminate\Support\Carbon::parse($startDate)->toDateString(),
                'end_date' => $endDate,
                'salary_amount' => $user->net_salary,
                'notes' => 'Contrat genere automatiquement pour initialiser le module RH.',
                'created_by' => $user->created_by,
                'updated_by' => $user->created_by,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_employee_contracts');
    }
};
