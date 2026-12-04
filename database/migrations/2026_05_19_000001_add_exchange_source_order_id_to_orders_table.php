<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('orders', 'exchange_source_order_id')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('exchange_source_order_id')
                ->nullable()
                ->after('shipper_id')
                ->constrained('orders')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('orders', 'exchange_source_order_id')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exchange_source_order_id');
        });
    }
};
