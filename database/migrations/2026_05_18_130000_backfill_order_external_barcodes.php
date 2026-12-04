<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $usedBarcodes = [];

        DB::table('orders')
            ->select(['id', 'external_barcode'])
            ->orderBy('id')
            ->chunkById(200, function ($orders) use (&$usedBarcodes) {
                foreach ($orders as $order) {
                    $barcode = trim((string) $order->external_barcode);

                    if ($barcode === '' || isset($usedBarcodes[$barcode])) {
                        $barcode = $this->generateBarcode((int) $order->id, $usedBarcodes);

                        DB::table('orders')
                            ->where('id', $order->id)
                            ->update(['external_barcode' => $barcode]);
                    }

                    $usedBarcodes[$barcode] = true;
                }
            });

        Schema::table('orders', function (Blueprint $table) {
            $table->unique('external_barcode');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['external_barcode']);
        });
    }

    private function generateBarcode(int $orderId, array $usedBarcodes): string
    {
        $base = $this->baseBarcode($orderId);
        $candidate = $base;
        $suffix = 1;

        while (isset($usedBarcodes[$candidate])) {
            $candidate = $base . '-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function baseBarcode(int $orderId): string
    {
        $raw = (string) max($orderId, 0);

        return strlen($raw) >= 12
            ? $raw
            : str_pad($raw, 12, '0', STR_PAD_LEFT);
    }
};
