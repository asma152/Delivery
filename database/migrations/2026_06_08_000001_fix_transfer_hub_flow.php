<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfer_loadings', function (Blueprint $table) {
            if (! Schema::hasColumn('transfer_loadings', 'leg')) {
                $table->tinyInteger('leg')->default(1)->after('transfer_manifest_id');
            }
        });

        // transfer_manifest_id doit etre nullable car un CHG contient plusieurs MNF via la table pivot.
        try {
            DB::statement('ALTER TABLE transfer_loadings MODIFY transfer_manifest_id BIGINT UNSIGNED NULL');
        } catch (Throwable $e) {
            // ignore si deja nullable ou autre moteur SQL
        }

        Schema::table('transfer_manifests', function (Blueprint $table) {
            if (! Schema::hasColumn('transfer_manifests', 'final_destination_name')) {
                $table->string('final_destination_name')->nullable()->after('destination_name');
            }
            if (! Schema::hasColumn('transfer_manifests', 'via_hub')) {
                $table->boolean('via_hub')->default(false)->after('final_destination_name');
            }
            if (! Schema::hasColumn('transfer_manifests', 'leg_number')) {
                $table->tinyInteger('leg_number')->default(1)->after('via_hub');
            }
            if (! Schema::hasColumn('transfer_manifests', 'hub_unload_status')) {
                $table->string('hub_unload_status', 30)->nullable()->after('leg_number');
            }
        });

        if (! Schema::hasTable('transfer_loading_manifest')) {
            Schema::create('transfer_loading_manifest', function (Blueprint $table) {
                $table->id();
                $table->foreignId('transfer_loading_id')->constrained('transfer_loadings')->cascadeOnDelete();
                $table->foreignId('transfer_manifest_id')->constrained('transfer_manifests')->cascadeOnDelete();
                $table->tinyInteger('leg')->default(1);
                $table->string('status', 20)->default('loaded');
                $table->foreignId('loaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('loaded_at')->nullable();
                $table->foreignId('unloaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('unloaded_at')->nullable();
                $table->timestamps();
                $table->unique(['transfer_loading_id', 'transfer_manifest_id'], 'tlm_loading_manifest_unique');
                $table->index(['transfer_manifest_id', 'leg'], 'tlm_manifest_leg_index');
            });
        } else {
            Schema::table('transfer_loading_manifest', function (Blueprint $table) {
                if (! Schema::hasColumn('transfer_loading_manifest', 'leg')) {
                    $table->tinyInteger('leg')->default(1)->after('transfer_manifest_id');
                }
                if (! Schema::hasColumn('transfer_loading_manifest', 'status')) {
                    $table->string('status', 20)->default('loaded')->after('leg');
                }
                if (! Schema::hasColumn('transfer_loading_manifest', 'loaded_by')) {
                    $table->foreignId('loaded_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('transfer_loading_manifest', 'loaded_at')) {
                    $table->timestamp('loaded_at')->nullable()->after('loaded_by');
                }
                if (! Schema::hasColumn('transfer_loading_manifest', 'unloaded_by')) {
                    $table->foreignId('unloaded_by')->nullable()->after('loaded_at')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('transfer_loading_manifest', 'unloaded_at')) {
                    $table->timestamp('unloaded_at')->nullable()->after('unloaded_by');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('transfer_manifests', function (Blueprint $table) {
            foreach (['hub_unload_status', 'leg_number', 'via_hub', 'final_destination_name'] as $column) {
                if (Schema::hasColumn('transfer_manifests', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('transfer_loadings', function (Blueprint $table) {
            if (Schema::hasColumn('transfer_loadings', 'leg')) {
                $table->dropColumn('leg');
            }
        });
    }
};
