<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Refonte transfert MySQL-safe v3 :
 * - Ne supprime pas les FK/index existants de transfer_manifest_id
 * - Rend transfer_manifest_id nullable si possible
 * - MySQL accepte plusieurs NULL dans un index UNIQUE, donc l'ancien unique ne bloque pas le nouveau flux
 * - Crée le pivot loading ↔ manifestes
 * - Ajoute transfer_manifest_id aux unload events pour scanner les manifestes
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) Pivot CHG ↔ manifestes
        if (! Schema::hasTable('transfer_loading_manifest')) {
            Schema::create('transfer_loading_manifest', function (Blueprint $table) {
                $table->id();

                $table->foreignId('transfer_loading_id')
                    ->constrained('transfer_loadings')
                    ->cascadeOnDelete();

                $table->foreignId('transfer_manifest_id')
                    ->constrained('transfer_manifests')
                    ->cascadeOnDelete();

                $table->string('status', 30)->default('loaded'); // loaded | unloaded
                $table->foreignId('loaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('loaded_at')->nullable();
                $table->foreignId('unloaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('unloaded_at')->nullable();
                $table->timestamps();

                $table->unique(
                    ['transfer_loading_id', 'transfer_manifest_id'],
                    'tlm_loading_manifest_unique'
                );

                $table->index('transfer_manifest_id', 'tlm_manifest_idx');
            });
        }

        // 2) Ajouter transfer_manifest_id dans transfer_unload_events
        if (Schema::hasTable('transfer_unload_events') && ! Schema::hasColumn('transfer_unload_events', 'transfer_manifest_id')) {
            Schema::table('transfer_unload_events', function (Blueprint $table) {
                $table->unsignedBigInteger('transfer_manifest_id')->nullable()->after('transfer_loading_id');
                $table->index('transfer_manifest_id', 'tue_manifest_idx');
            });

            try {
                DB::statement('
                    ALTER TABLE transfer_unload_events
                    ADD CONSTRAINT transfer_unload_events_transfer_manifest_id_foreign
                    FOREIGN KEY (transfer_manifest_id)
                    REFERENCES transfer_manifests(id)
                    ON DELETE SET NULL
                ');
            } catch (\Throwable $e) {
                // Si la FK existe déjà ou si MySQL refuse, on garde la colonne/index.
            }
        }

        // 3) Garder transfer_manifest_id pour compat, mais le rendre nullable.
        // Ne pas supprimer l'unique/FK : les noms varient selon la DB, et MySQL accepte plusieurs NULL dans UNIQUE.
        if (Schema::hasTable('transfer_loadings') && Schema::hasColumn('transfer_loadings', 'transfer_manifest_id')) {
            try {
                DB::statement('ALTER TABLE transfer_loadings MODIFY transfer_manifest_id BIGINT UNSIGNED NULL');
            } catch (\Throwable $e) {
                // Si MySQL refuse à cause d'une contrainte existante, continuer.
                // Le nouveau code doit créer les CHG avec transfer_manifest_id = NULL uniquement si la colonne est nullable.
            }
        }

        // 4) S'assurer que leg existe
        if (Schema::hasTable('transfer_loadings') && ! Schema::hasColumn('transfer_loadings', 'leg')) {
            Schema::table('transfer_loadings', function (Blueprint $table) {
                $table->tinyInteger('leg')->default(1)->after('transfer_manifest_id');
            });
        }

        // 5) Migrer anciennes données 1 manifeste / 1 CHG vers pivot
        if (Schema::hasTable('transfer_loading_manifest') && Schema::hasTable('transfer_loadings')) {
            $oldLoadings = DB::table('transfer_loadings')
                ->whereNotNull('transfer_manifest_id')
                ->get(['id', 'transfer_manifest_id', 'status', 'created_by', 'created_at', 'updated_at']);

            foreach ($oldLoadings as $row) {
                DB::table('transfer_loading_manifest')->updateOrInsert(
                    [
                        'transfer_loading_id'  => $row->id,
                        'transfer_manifest_id' => $row->transfer_manifest_id,
                    ],
                    [
                        'status'      => $row->status === 'arrived' ? 'unloaded' : 'loaded',
                        'loaded_by'   => $row->created_by,
                        'loaded_at'   => $row->created_at,
                        'unloaded_by' => $row->status === 'arrived' ? $row->created_by : null,
                        'unloaded_at' => $row->status === 'arrived' ? $row->updated_at : null,
                        'created_at'  => $row->created_at ?: now(),
                        'updated_at'  => now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('transfer_unload_events') && Schema::hasColumn('transfer_unload_events', 'transfer_manifest_id')) {
            try {
                DB::statement('ALTER TABLE transfer_unload_events DROP FOREIGN KEY transfer_unload_events_transfer_manifest_id_foreign');
            } catch (\Throwable $e) {}

            try {
                DB::statement('ALTER TABLE transfer_unload_events DROP INDEX tue_manifest_idx');
            } catch (\Throwable $e) {}

            Schema::table('transfer_unload_events', function (Blueprint $table) {
                $table->dropColumn('transfer_manifest_id');
            });
        }

        Schema::dropIfExists('transfer_loading_manifest');
    }
};
