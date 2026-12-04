<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('package_type')->nullable()->after('content');
            $table->string('internal_reference')->nullable()->after('external_barcode');
            $table->boolean('free_delivery')->default(false)->after('fragile');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'package_type',
                'internal_reference',
                'free_delivery',
            ]);
        });
    }
};
