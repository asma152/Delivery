<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_rules', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('icon')->default('Package Plus');
            $table->boolean('is_active')->default(true);
            $table->json('view_roles')->nullable();
            $table->json('execute_roles')->nullable();
            $table->json('allowed_statuses')->nullable();
            $table->boolean('requires_depot')->default(true);
            $table->string('target_status')->default('Au dépôt');
            $table->timestamps();
        });

        DB::table('stock_rules')->insert([
            'key' => 'add-to-stock',
            'name' => 'Ajout au Stock',
            'icon' => 'Package Plus',
            'is_active' => true,
            'view_roles' => json_encode(['admin', 'agent_stock', 'chef_stock'], JSON_UNESCAPED_UNICODE),
            'execute_roles' => json_encode(['admin', 'agent_stock', 'chef_stock'], JSON_UNESCAPED_UNICODE),
            'allowed_statuses' => json_encode(['En attente'], JSON_UNESCAPED_UNICODE),
            'requires_depot' => true,
            'target_status' => 'Au dépôt',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_rules');
    }
};
