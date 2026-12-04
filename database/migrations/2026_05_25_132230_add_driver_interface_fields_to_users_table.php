<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'vehicle_type')) {
                $table->string('vehicle_type')->nullable()->after('vehicle_registration');
            }

            if (!Schema::hasColumn('users', 'vehicle_brand')) {
                $table->string('vehicle_brand')->nullable()->after('vehicle_type');
            }

            if (!Schema::hasColumn('users', 'vehicle_model')) {
                $table->string('vehicle_model')->nullable()->after('vehicle_brand');
            }

            if (!Schema::hasColumn('users', 'vehicle_capacity')) {
                $table->decimal('vehicle_capacity', 10, 2)->nullable()->after('vehicle_model');
            }

            if (!Schema::hasColumn('users', 'vehicle_year')) {
                $table->unsignedSmallInteger('vehicle_year')->nullable()->after('vehicle_capacity');
            }

            if (!Schema::hasColumn('users', 'vehicle_color')) {
                $table->string('vehicle_color')->nullable()->after('vehicle_year');
            }

            if (!Schema::hasColumn('users', 'vehicle_photo_path')) {
                $table->string('vehicle_photo_path')->nullable()->after('vehicle_color');
            }

            if (!Schema::hasColumn('users', 'manager_name')) {
                $table->string('manager_name')->nullable()->after('driver_type');
            }

            if (!Schema::hasColumn('users', 'contract_type')) {
                $table->string('contract_type')->nullable()->after('manager_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = [
                'vehicle_type',
                'vehicle_brand',
                'vehicle_model',
                'vehicle_capacity',
                'vehicle_year',
                'vehicle_color',
                'vehicle_photo_path',
                'manager_name',
                'contract_type',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};