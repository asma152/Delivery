<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfer_manifests', function (Blueprint $table) {
            $table->unsignedSmallInteger('bags_count')->default(1)->after('notes');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('inventory_status')->nullable()->after('order_status');
            $table->text('inventory_notes')->nullable()->after('inventory_status');
            $table->timestamp('inventory_updated_at')->nullable()->after('inventory_notes');
            $table->unsignedBigInteger('inventory_updated_by')->nullable()->after('inventory_updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('transfer_manifests', function (Blueprint $table) {
            $table->dropColumn('bags_count');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['inventory_status', 'inventory_notes', 'inventory_updated_at', 'inventory_updated_by']);
        });
    }
};
