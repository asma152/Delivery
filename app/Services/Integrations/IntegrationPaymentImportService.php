<?php

namespace App\Services\Integrations;

use App\Models\Integration;
use App\Models\IntegrationOperation;
use App\Models\Order;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class IntegrationPaymentImportService
{
    public function confirmFromFile(Integration $integration, UploadedFile $file): array
    {
        $codes = $this->extractCodes($file);

        if ($codes === []) {
            throw new RuntimeException('Aucun code-barres détecté dans le fichier.');
        }

        $orders = $this->matchingOrders($integration, $codes)->get();

        if ($orders->isEmpty()) {
            throw new RuntimeException('Aucune commande éligible ne correspond au fichier importé.');
        }

        return DB::transaction(function () use ($integration, $file, $codes, $orders) {
            $operation = IntegrationOperation::create([
                'integration_id' => $integration->id,
                'type' => 'payment',
                'status' => 'closed',
                'opened_by' => auth()->id(),
                'closed_by' => auth()->id(),
                'opened_at' => now(),
                'closed_at' => now(),
                'orders_count' => $orders->count(),
                'paid_count' => $orders->count(),
                'delivered_count' => $orders->where('order_status', IntegrationCatalogService::STATUS_DELIVERED)->count(),
                'returned_count' => $orders->whereIn('order_status', app(IntegrationCatalogService::class)->returnStatuses())->count(),
                'total_amount' => $orders->sum('total'),
                'summary' => [
                    'source' => 'excel_import',
                    'file_name' => $file->getClientOriginalName(),
                    'detected_codes' => count($codes),
                    'matched_orders' => $orders->count(),
                    'confirmed_amount' => (float) $orders->sum('total'),
                    'delivered' => $orders->where('order_status', IntegrationCatalogService::STATUS_DELIVERED)->count(),
                    'confirmed_at' => now()->format('d/m/Y H:i:s'),
                    'note' => 'Paiement partenaire confirmé sans modifier le statut paiement client.',
                ],
            ]);

            foreach ($orders as $order) {
                $beforeIntegrationStatus = $order->integration_status;

                $operation->orders()->attach($order->id, [
                    'stage_status' => 'payment_confirmed',
                    'scanned_by' => auth()->id(),
                    'scanned_at' => now(),
                    'amount' => $order->total,
                    'note' => 'Paiement partenaire confirmé par fichier ' . $file->getClientOriginalName(),
                ]);

                $order->update([
                    'integration_status' => 'payment_confirmed',
                    'integration_payment_confirmed_at' => now(),
                ]);

                $order->histories()->create([
                    'actor_id' => auth()->id(),
                    'action' => 'integration_payment_import',
                    'title' => 'Paiement partenaire confirmé',
                    'description' => "Paiement partenaire confirmé par import fichier dans l'opération #{$operation->id}.",
                    'field_changes' => [
                        [
                            'label' => 'Statut intégration',
                            'old' => $beforeIntegrationStatus,
                            'new' => 'payment_confirmed',
                        ],
                    ],
                ]);
            }

            return [
                'operation' => $operation,
                'detected_codes' => count($codes),
                'matched_orders' => $orders->count(),
                'total_amount' => (float) $orders->sum('total'),
            ];
        });
    }

    private function matchingOrders(Integration $integration, array $codes)
    {
        $paymentStatuses = $integration->payment_allowed_statuses ?: [
            IntegrationCatalogService::PAYMENT_UNPAID,
            'En attente',
        ];

        return Order::query()
            ->where('integration_id', $integration->id)
            ->whereNull('integration_payment_confirmed_at')
            ->whereIn('payment_status', $paymentStatuses)
            ->where('order_status', IntegrationCatalogService::STATUS_DELIVERED)
            ->where(function ($query) {
                $query->whereNull('integration_status')
                    ->orWhereNotIn('integration_status', ['payment_confirmed', 'paid']);
            })
            ->where(function ($query) use ($codes) {
                foreach (array_chunk($codes, 400) as $chunk) {
                    $query->orWhereIn('integration_barcode', $chunk)
                        ->orWhereIn('external_barcode', $chunk)
                        ->orWhereIn('internal_reference', $chunk);
                }
            });
    }

    private function extractCodes(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (!in_array($extension, ['xlsx', 'xls', 'csv'], true)) {
            throw new RuntimeException('Format invalide. Utilisez un fichier Excel ou CSV.');
        }

        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();

        $codes = [];

        foreach ($sheet->toArray(null, true, true, true) as $row) {
            foreach ($row as $cell) {
                $value = trim((string) $cell);

                if ($value === '') {
                    continue;
                }

                $clean = preg_replace('/\s+/', '', $value);

                if (strlen($clean) >= 4) {
                    $codes[] = $clean;
                }
            }
        }

        return collect($codes)
            ->map(fn ($code) => trim((string) $code))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
