<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Runsheets : chaque runsheet appartient désormais à un dépôt
        //    Permet à chaque dépôt d'avoir sa caisse indépendante
        Schema::table('runsheets', function (Blueprint $table) {
            $table->foreignId('depot_id')
                ->nullable()
                ->after('id')
                ->constrained('depots')
                ->nullOnDelete();
        });

        // 2. Orders : marqueur colis passager (déposé physiquement au guichet)
        //    Exclut ces colis des paiements expéditeur
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('is_walk_in')
                ->default(false)
                ->after('shipper_id')
                ->comment('Colis déposé physiquement au guichet — finance indépendante des expéditeurs');
        });
    }

    public function down(): void
    {
        Schema::table('runsheets', function (Blueprint $table) {
            $table->dropForeign(['depot_id']);
            $table->dropColumn('depot_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('is_walk_in');
        });
    }
};
