<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('izo_network_posts', function (Blueprint $table) {
            if (!Schema::hasColumn('izo_network_posts', 'color')) {
                $table->string('color', 40)->default('indigo')->after('category');
            }

            if (!Schema::hasColumn('izo_network_posts', 'direction')) {
                $table->string('direction', 20)->default('ltr')->after('color');
            }

            if (!Schema::hasColumn('izo_network_posts', 'target_roles')) {
                $table->json('target_roles')->nullable()->after('direction');
            }
        });
    }

    public function down(): void
    {
        Schema::table('izo_network_posts', function (Blueprint $table) {
            $dropColumns = [];

            foreach (['color', 'direction', 'target_roles'] as $column) {
                if (Schema::hasColumn('izo_network_posts', $column)) {
                    $dropColumns[] = $column;
                }
            }

            if ($dropColumns !== []) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
