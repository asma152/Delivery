<?php

namespace App\Support\Orders;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

class OrderBarcodeService
{
    public function ensureExternalBarcode(Order $order): string
    {
        $barcode = trim((string) $order->external_barcode);

        if ($barcode !== '') {
            return $barcode;
        }

        $barcode = $this->generateUniqueFromOrderId((int) $order->id);

        $order->forceFill([
            'external_barcode' => $barcode,
        ])->saveQuietly();

        return $barcode;
    }

    public function resolve(Order $order): string
    {
        $externalBarcode = trim((string) $order->external_barcode);

        if ($externalBarcode !== '') {
            return $externalBarcode;
        }

        $integrationBarcode = trim((string) $order->integration_barcode);

        if ($integrationBarcode !== '') {
            return $integrationBarcode;
        }

        $internalReference = trim((string) $order->internal_reference);

        if ($internalReference !== '') {
            return $internalReference;
        }

        return $this->generateBaseFromOrderId((int) $order->id);
    }

    public function generateUniqueFromOrderId(int $orderId): string
    {
        $base = $this->generateBaseFromOrderId($orderId);
        $candidate = $base;
        $suffix = 1;

        while ($this->existsOnAnotherOrder($candidate, $orderId)) {
            $candidate = $base . '-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }

    public function generateBaseFromOrderId(int $orderId): string
    {
        $raw = (string) max($orderId, 0);

        return strlen($raw) >= 12
            ? $raw
            : str_pad($raw, 12, '0', STR_PAD_LEFT);
    }

    private function existsOnAnotherOrder(string $barcode, int $orderId): bool
    {
        return DB::table('orders')
            ->where('external_barcode', $barcode)
            ->where('id', '!=', $orderId)
            ->exists();
    }
}
