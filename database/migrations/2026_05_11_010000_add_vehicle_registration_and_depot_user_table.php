<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'vehicle_registration')) {
                $table->string('vehicle_registration')->nullable()->unique()->after('cin');
            }
        });

        if (!Schema::hasTable('depot_user')) {
            Schema::create('depot_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('depot_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['depot_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('depot_user');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'vehicle_registration')) {
                $table->dropUnique(['vehicle_registration']);
                $table->dropColumn('vehicle_registration');
            }
        });
    }
};
