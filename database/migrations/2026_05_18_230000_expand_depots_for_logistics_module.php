<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('depots', function (Blueprint $table) {
            if (!Schema::hasColumn('depots', 'region')) {
                $table->string('region', 120)->nullable()->after('code');
            }

            if (!Schema::hasColumn('depots', 'responsible_user_id')) {
                $table->foreignId('responsible_user_id')->nullable()->after('region')->constrained('users')->nullOnDelete();
            }

            if (!Schema::hasColumn('depots', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('responsible_user_id')->constrained('users')->nullOnDelete();
            }

            if (!Schema::hasColumn('depots', 'phone')) {
                $table->string('phone', 50)->nullable()->after('location');
            }

            if (!Schema::hasColumn('depots', 'email')) {
                $table->string('email')->nullable()->after('phone');
            }

            if (!Schema::hasColumn('depots', 'address')) {
                $table->text('address')->nullable()->after('email');
            }

            if (!Schema::hasColumn('depots', 'capacity_sqm')) {
                $table->decimal('capacity_sqm', 12, 2)->nullable()->after('address');
            }

            if (!Schema::hasColumn('depots', 'opening_time')) {
                $table->string('opening_time', 10)->nullable()->after('capacity_sqm');
            }

            if (!Schema::hasColumn('depots', 'closing_time')) {
                $table->string('closing_time', 10)->nullable()->after('opening_time');
            }

            if (!Schema::hasColumn('depots', 'opening_days')) {
                $table->json('opening_days')->nullable()->after('closing_time');
            }

            if (!Schema::hasColumn('depots', 'description')) {
                $table->text('description')->nullable()->after('opening_days');
            }

            if (!Schema::hasColumn('depots', 'max_couriers')) {
                $table->unsignedInteger('max_couriers')->nullable()->after('description');
            }

            if (!Schema::hasColumn('depots', 'max_vehicles')) {
                $table->unsignedInteger('max_vehicles')->nullable()->after('max_couriers');
            }

            if (!Schema::hasColumn('depots', 'coverage_km')) {
                $table->decimal('coverage_km', 10, 2)->nullable()->after('max_vehicles');
            }

            if (!Schema::hasColumn('depots', 'depot_type')) {
                $table->string('depot_type', 120)->nullable()->after('coverage_km');
            }

            if (!Schema::hasColumn('depots', 'delivery_zone')) {
                $table->string('delivery_zone', 255)->nullable()->after('depot_type');
            }

            if (!Schema::hasColumn('depots', 'avg_processing_minutes')) {
                $table->unsignedInteger('avg_processing_minutes')->nullable()->after('delivery_zone');
            }

            if (!Schema::hasColumn('depots', 'is_sunday_open')) {
                $table->boolean('is_sunday_open')->default(false)->after('avg_processing_minutes');
            }
        });

        if (!Schema::hasTable('depot_images')) {
            Schema::create('depot_images', function (Blueprint $table) {
                $table->id();
                $table->foreignId('depot_id')->constrained()->cascadeOnDelete();
                $table->string('path');
                $table->string('original_name')->nullable();
                $table->boolean('is_cover')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        DB::table('depots')
            ->whereNull('address')
            ->whereNotNull('location')
            ->update(['address' => DB::raw('location')]);

        DB::table('depots')
            ->whereNull('opening_time')
            ->update(['opening_time' => '08:00']);

        DB::table('depots')
            ->whereNull('closing_time')
            ->update(['closing_time' => '18:00']);

        DB::table('depots')
            ->whereNull('opening_days')
            ->update(['opening_days' => json_encode(['Lun', 'Mar', 'Mer', 'Jeu', 'Ven'])]);
    }

    public function down(): void
    {
        Schema::dropIfExists('depot_images');

        Schema::table('depots', function (Blueprint $table) {
            if (Schema::hasColumn('depots', 'responsible_user_id')) {
                $table->dropConstrainedForeignId('responsible_user_id');
            }

            if (Schema::hasColumn('depots', 'created_by')) {
                $table->dropConstrainedForeignId('created_by');
            }

            $columns = [
                'region',
                'phone',
                'email',
                'address',
                'capacity_sqm',
                'opening_time',
                'closing_time',
                'opening_days',
                'description',
                'max_couriers',
                'max_vehicles',
                'coverage_km',
                'depot_type',
                'delivery_zone',
                'avg_processing_minutes',
                'is_sunday_open',
            ];

            $existingColumns = array_values(array_filter($columns, fn (string $column) => Schema::hasColumn('depots', $column)));

            if ($existingColumns !== []) {
                $table->dropColumn($existingColumns);
            }
        });
    }
};
