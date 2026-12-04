<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'secondary_phone')) {
                $table->string('secondary_phone', 50)->nullable()->after('phone');
            }

            if (!Schema::hasColumn('users', 'gender')) {
                $table->string('gender', 20)->nullable()->after('cin');
            }

            if (!Schema::hasColumn('users', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('gender');
            }

            if (!Schema::hasColumn('users', 'nationality')) {
                $table->string('nationality', 120)->nullable()->after('date_of_birth');
            }

            if (!Schema::hasColumn('users', 'social_security_number')) {
                $table->string('social_security_number', 80)->nullable()->after('nationality');
            }

            if (!Schema::hasColumn('users', 'family_status')) {
                $table->string('family_status', 40)->nullable()->after('social_security_number');
            }

            if (!Schema::hasColumn('users', 'children_count')) {
                $table->unsignedTinyInteger('children_count')->default(0)->after('family_status');
            }

            if (!Schema::hasColumn('users', 'is_head_of_family')) {
                $table->boolean('is_head_of_family')->default(false)->after('children_count');
            }

            if (!Schema::hasColumn('users', 'emergency_contact_name')) {
                $table->string('emergency_contact_name')->nullable()->after('is_head_of_family');
            }

            if (!Schema::hasColumn('users', 'emergency_contact_phone')) {
                $table->string('emergency_contact_phone', 50)->nullable()->after('emergency_contact_name');
            }

            if (!Schema::hasColumn('users', 'emergency_contact_relationship')) {
                $table->string('emergency_contact_relationship', 80)->nullable()->after('emergency_contact_phone');
            }

            if (!Schema::hasColumn('users', 'bank_name')) {
                $table->string('bank_name')->nullable()->after('emergency_contact_relationship');
            }

            if (!Schema::hasColumn('users', 'rib_number')) {
                $table->string('rib_number', 120)->nullable()->after('bank_name');
            }

            if (!Schema::hasColumn('users', 'bank_account_number')) {
                $table->string('bank_account_number', 120)->nullable()->after('rib_number');
            }

            if (!Schema::hasColumn('users', 'driver_type')) {
                $table->string('driver_type', 40)->default('independant')->after('role');
            }

            if (!Schema::hasColumn('users', 'is_flat_rate')) {
                $table->boolean('is_flat_rate')->default(true)->after('driver_type');
            }

            if (!Schema::hasColumn('users', 'is_young_entrepreneur')) {
                $table->boolean('is_young_entrepreneur')->default(false)->after('is_flat_rate');
            }

            if (!Schema::hasColumn('users', 'vehicle_name')) {
                $table->string('vehicle_name')->nullable()->after('vehicle_registration');
            }

            if (!Schema::hasColumn('users', 'average_rating')) {
                $table->decimal('average_rating', 3, 1)->nullable()->after('delivered_rate');
            }

            if (!Schema::hasColumn('users', 'notes')) {
                $table->text('notes')->nullable()->after('average_rating');
            }

            if (!Schema::hasColumn('users', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            }

            if (!Schema::hasColumn('users', 'activated_at')) {
                $table->timestamp('activated_at')->nullable()->after('last_login_at');
            }

            if (!Schema::hasColumn('users', 'deactivated_at')) {
                $table->timestamp('deactivated_at')->nullable()->after('activated_at');
            }
        });

        DB::table('users')
            ->whereIn('role', ['livreur', 'livreur_prive', 'driver'])
            ->whereNull('activated_at')
            ->where(function ($query) {
                $query->where('status', 'active')
                    ->orWhereNull('status');
            })
            ->update([
                'driver_type' => 'independant',
                'activated_at' => now(),
            ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'created_by')) {
                $table->dropConstrainedForeignId('created_by');
            }

            $columns = [
                'secondary_phone',
                'gender',
                'date_of_birth',
                'nationality',
                'social_security_number',
                'family_status',
                'children_count',
                'is_head_of_family',
                'emergency_contact_name',
                'emergency_contact_phone',
                'emergency_contact_relationship',
                'bank_name',
                'rib_number',
                'bank_account_number',
                'driver_type',
                'is_flat_rate',
                'is_young_entrepreneur',
                'vehicle_name',
                'average_rating',
                'notes',
                'activated_at',
                'deactivated_at',
            ];

            $existingColumns = array_values(array_filter($columns, fn (string $column) => Schema::hasColumn('users', $column)));

            if ($existingColumns !== []) {
                $table->dropColumn($existingColumns);
            }
        });
    }
};
