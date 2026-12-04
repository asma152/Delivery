<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('delivered_rate', 10, 2)->default(0)->after('status');
            $table->decimal('returned_rate', 10, 2)->default(0)->after('delivered_rate');
            $table->decimal('tax_rate', 5, 2)->default(0)->after('returned_rate');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('shipper_id')->nullable()->after('sender')->constrained('users')->nullOnDelete();
            $table->string('current_depot')->default('IZO-1 - Izo Depot')->after('payment_status');
            $table->string('payment_method')->default('Cash')->after('current_depot');
            $table->decimal('shipper_delivered_rate', 10, 2)->default(0)->after('total');
            $table->decimal('shipper_returned_rate', 10, 2)->default(0)->after('shipper_delivered_rate');
            $table->decimal('shipper_tax_rate', 5, 2)->default(0)->after('shipper_returned_rate');
            $table->string('integration_name')->default('No Integration')->after('external_barcode');
            $table->string('integration_barcode')->nullable()->after('integration_name');
            $table->decimal('integration_delivered_rate', 10, 2)->default(0)->after('integration_barcode');
            $table->decimal('integration_returned_rate', 10, 2)->default(0)->after('integration_delivered_rate');
            $table->boolean('tracking_enabled')->default(false)->after('integration_returned_rate');
            $table->timestamp('resend_requested_at')->nullable()->after('tracking_enabled');
        });

        $shipperMap = DB::table('users')
            ->whereIn('role', ['expediteur', 'shipper'])
            ->get(['id', 'name', 'delivered_rate', 'returned_rate', 'tax_rate'])
            ->keyBy('name');

        DB::table('orders')
            ->select(['id', 'sender'])
            ->orderBy('id')
            ->get()
            ->each(function ($order) use ($shipperMap) {
                if (!$order->sender || !$shipperMap->has($order->sender)) {
                    return;
                }

                $shipper = $shipperMap->get($order->sender);

                DB::table('orders')
                    ->where('id', $order->id)
                    ->update([
                        'shipper_id' => $shipper->id,
                        'shipper_delivered_rate' => $shipper->delivered_rate,
                        'shipper_returned_rate' => $shipper->returned_rate,
                        'shipper_tax_rate' => $shipper->tax_rate,
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shipper_id');
            $table->dropColumn([
                'current_depot',
                'payment_method',
                'shipper_delivered_rate',
                'shipper_returned_rate',
                'shipper_tax_rate',
                'integration_name',
                'integration_barcode',
                'integration_delivered_rate',
                'integration_returned_rate',
                'tracking_enabled',
                'resend_requested_at',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'delivered_rate',
                'returned_rate',
                'tax_rate',
            ]);
        });
    }
};
