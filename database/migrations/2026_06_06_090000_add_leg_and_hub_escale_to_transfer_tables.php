<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── 1. transfer_loadings : transformer la contrainte unique en index composite
        //    MySQL : la FK utilise l'index unique — il faut d'abord supprimer la FK
        Schema::table('transfer_loadings', function (Blueprint $table) {
            // 1a. Supprimer la FK (qui utilise l'unique index comme support)
            if (DB::getDriverName() !== 'sqlite') {
                try {
                    $table->dropForeign('transfer_loadings_transfer_manifest_id_foreign');
                } catch (\Throwable) {}

                // 1b. Supprimer l'index unique maintenant libéré
                try {
                    $table->dropUnique('transfer_loadings_transfer_manifest_id_unique');
                } catch (\Throwable) {}
            }

            // 1c. Ajouter la colonne leg
            $table->tinyInteger('leg')->default(1)->after('transfer_manifest_id');

            // 1d. Recréer la FK (sans unique — utilise un index regular auto-créé par Laravel)
            $table->foreign('transfer_manifest_id')
                ->references('id')->on('transfer_manifests')
                ->cascadeOnDelete();

            // 1e. Index composite unique : un seul leg 1 et un seul leg 2 par manifeste
            $table->unique(['transfer_manifest_id', 'leg'], 'transfer_loadings_manifest_leg_unique');
        });

        // ── 2. transfer_manifests : statut d'escale hub
        Schema::table('transfer_manifests', function (Blueprint $table) {
            // null = pas encore à l'escale
            // 'hub_arrived'  = leg 1 déchargé à Sousse
            // 'leg2_loading' = chargement leg 2 en cours
            // 'leg2_transit' = leg 2 en route
            $table->string('hub_unload_status', 30)->nullable()->after('leg_number');
        });
    }

    public function down(): void
    {
        Schema::table('transfer_manifests', function (Blueprint $table) {
            $table->dropColumn('hub_unload_status');
        });

        Schema::table('transfer_loadings', function (Blueprint $table) {
            $table->dropUnique('transfer_loadings_manifest_leg_unique');
            $table->dropColumn('leg');
        });

        // Remettre la contrainte unique originale
        Schema::table('transfer_loadings', function (Blueprint $table) {
            $table->unique('transfer_manifest_id');
        });
    }
};
