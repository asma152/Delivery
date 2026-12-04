<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('transfer_loading_manifest')) {
            return;
        }

        Schema::table('transfer_loading_manifest', function (Blueprint $table) {

            if (! Schema::hasColumn('transfer_loading_manifest', 'leg')) {
                $table->tinyInteger('leg')
                    ->default(1)
                    ->after('transfer_manifest_id');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('transfer_loading_manifest')) {
            return;
        }

        Schema::table('transfer_loading_manifest', function (Blueprint $table) {

            if (Schema::hasColumn('transfer_loading_manifest', 'leg')) {
                $table->dropColumn('leg');
            }
        });
    }
};