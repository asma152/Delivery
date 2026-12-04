<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('is_exchange')->default(false)->after('sender');
            $table->string('phone')->nullable()->after('client_name');
            $table->text('address')->nullable()->after('city');
            $table->unsignedTinyInteger('quantity')->default(1)->after('phone');
            $table->unsignedTinyInteger('package_count')->default(1)->after('quantity');
            $table->text('content')->nullable()->after('package_count');
            $table->text('notes')->nullable()->after('content');
            $table->text('private_note')->nullable()->after('notes');
            $table->string('external_barcode')->nullable()->after('private_note');
            $table->boolean('allow_open')->default(true)->after('external_barcode');
            $table->boolean('fragile')->default(false)->after('allow_open');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'is_exchange',
                'phone',
                'address',
                'quantity',
                'package_count',
                'content',
                'notes',
                'private_note',
                'external_barcode',
                'allow_open',
                'fragile',
            ]);
        });
    }
};
