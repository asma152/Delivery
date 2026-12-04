<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('depot_cash_entries', function (Blueprint $table) {
            // Montant et nombre de colis passager (is_walk_in) dans la remise du livreur
            $table->decimal('walk_in_amount', 10, 2)->default(0)->after('expected_amount')
                ->comment('Part colis passager guichet dans le montant attendu');
            $table->unsignedInteger('walk_in_count')->default(0)->after('walk_in_amount')
                ->comment('Nombre de colis passager guichet dans le lot du livreur');
        });
    }

    public function down(): void
    {
        Schema::table('depot_cash_entries', function (Blueprint $table) {
            $table->dropColumn(['walk_in_amount', 'walk_in_count']);
        });
    }
};
