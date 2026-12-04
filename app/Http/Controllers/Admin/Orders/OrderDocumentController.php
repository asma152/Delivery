<?php

namespace App\Http\Controllers\Admin\Orders;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderHistory;
use App\Support\Documents\PrintCodeService;
use App\Support\Orders\OrderBarcodeService;
use App\Support\Roles\RoleCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderDocumentController extends Controller
{
    public function __construct(
        private readonly OrderBarcodeService $barcodes,
        private readonly PrintCodeService $printCodes,
    ) {
    }

    public function printManifest(Request $request): View
    {
        $orders = $this->selectedOrders($request);
        $firstOrder = $orders->first();
        $singleShipper = $this->singleShipper($orders);

        return view('admin.orders.print-manifest', [
            'orders' => $orders,
            'documentTitle' => 'Manifeste',
            'depotLabel' => $this->depotLabel($orders),
            'shipperName' => $this->shipperName($orders),
            'shipperAddress' => $singleShipper?->address ?: '-',
            'shipperPhone' => $singleShipper?->phone ?: '-',
            'shipperVatNumber' => data_get($singleShipper, 'vat_number', '-'),
            'totalOrders' => $orders->count(),
            'totalPackages' => (int) $orders->sum('package_count'),
            'totalAmount' => (float) $orders->sum('total'),
            'generatedAt' => now(),
            'barcodeReference' => $firstOrder ? $this->barcodes->resolve($firstOrder) : null,
        ]);
    }

    public function printDeliveryNotes(Request $request): View
    {
        $orders = $this->selectedOrders($request);

        $documents = $orders->map(function (Order $order) {
            $barcode = $this->barcodes->resolve($order);
            $shipper = $order->shipper;

            return [
                'order' => $order,
                'barcode' => $barcode,
                'barcode_svg' => $this->printCodes->barcodeSvg($barcode, 44, 2),
                'barcode_footer_svg' => $this->printCodes->barcodeSvg($barcode, 34, 2),
                'qr_svg' => $this->printCodes->qrSvg($this->qrPayload($order, $barcode), 118),
                'display_id' => '#' . str_pad((string) $order->id, 7, '0', STR_PAD_LEFT),
                'depot_label' => $order->current_depot ?: 'IZO-1 - Dépôt Wassili Route',
                'shipper_name' => $shipper?->name ?: ($order->sender ?: 'Expediteur inconnu'),
                'shipper_address' => $shipper?->address ?: '-',
                'shipper_phone' => $shipper?->phone ?: '-',
            ];
        });

        return view('admin.orders.print-delivery-notes', [
            'documents' => $documents,
            'generatedAt' => now(),
        ]);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $orders = $this->selectedOrders($request);
        $columns = $this->exportColumns();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Commandes');

        foreach (array_values($columns) as $index => $column) {
            $cell = Coordinate::stringFromColumnIndex($index + 1) . '1';
            $sheet->setCellValue($cell, $column['label']);
        }

        $sheet->getStyle('1:1')->getFont()->setBold(true);

        foreach ($orders->values() as $rowIndex => $order) {
            $excelRow = $rowIndex + 2;

            foreach (array_values($columns) as $columnIndex => $column) {
                $cell = Coordinate::stringFromColumnIndex($columnIndex + 1) . $excelRow;
                $value = $column['value']($order);

                if (($column['string'] ?? false) === true) {
                    $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
                    continue;
                }

                $sheet->setCellValue($cell, $value);
            }
        }

        foreach (range(1, count($columns)) as $index) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index))->setAutoSize(true);
        }

        $fileName = sprintf('commandes_%s.xlsx', now()->format('Ymd_His'));

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function selectedOrders(Request $request): Collection
    {
        $validated = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
        ]);

        $selectedIds = collect($validated['order_ids'])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $orders = Order::query()
            ->with([
                'shipper:id,name,email,phone,address,vat_number',
                'histories' => function ($query) {
                    $query->select([
                        'id',
                        'order_id',
                        'action',
                        'field_changes',
                        'created_at',
                    ])->latest('created_at')->latest('id');
                },
            ])
            ->when(RoleCatalog::isPortalRole((string) $request->user()?->role, 'shipper'), function ($query) use ($request) {
                $query->where('shipper_id', $request->user()->id);
            })
            ->whereIn('id', $selectedIds)
            ->get()
            ->sortBy(fn (Order $order) => $selectedIds->search($order->id))
            ->values();

        abort_unless($orders->count() === $selectedIds->count(), 404);

        return $orders;
    }

    private function exportColumns(): array
    {
        return [
            [
                'label' => 'Order ID',
                'string' => true,
                'value' => fn (Order $order) => (string) $order->id,
            ],
            [
                'label' => 'Barcode',
                'string' => true,
                'value' => fn (Order $order) => $this->barcodes->resolve($order),
            ],
            [
                'label' => 'Name',
                'value' => fn (Order $order) => $order->client_name ?: '-',
            ],
            [
                'label' => 'Phone',
                'string' => true,
                'value' => fn (Order $order) => $order->phone ?: '-',
            ],
            [
                'label' => 'Address',
                'value' => fn (Order $order) => $order->address ?: '-',
            ],
            [
                'label' => 'Status',
                'value' => fn (Order $order) => $order->order_status ?: '-',
            ],
            [
                'label' => 'Content',
                'value' => fn (Order $order) => $order->content ?: '-',
            ],
            [
                'label' => 'Note',
                'value' => fn (Order $order) => $order->notes ?: '-',
            ],
            [
                'label' => 'Payment Status',
                'value' => fn (Order $order) => $order->payment_status ?: '-',
            ],
            [
                'label' => 'Total',
                'value' => fn (Order $order) => (float) $order->total,
            ],
            [
                'label' => 'City',
                'value' => fn (Order $order) => $order->city ?: '-',
            ],
            [
                'label' => 'Integration Barcode',
                'string' => true,
                'value' => fn (Order $order) => $order->integration_barcode ?: '-',
            ],
            [
                'label' => 'External Barcode',
                'string' => true,
                'value' => fn (Order $order) => $order->external_barcode ?: '-',
            ],
            [
                'label' => 'Source',
                'value' => fn (Order $order) => $order->shipper?->name ?: ($order->sender ?: '-'),
            ],
            [
                'label' => 'Created At',
                'value' => fn (Order $order) => optional($order->created_at)->format('Y-m-d H:i:s') ?: '-',
            ],
            [
                'label' => 'Delivered At',
                'value' => fn (Order $order) => $this->deliveredAtLabel($order),
            ],
        ];
    }

    private function deliveredAtLabel(Order $order): string
    {
        if ($order->order_status === 'Livré') {
            $deliveredHistory = $order->histories->first(function (OrderHistory $history) {
                return collect($history->field_changes ?? [])->contains(function ($change) {
                    return (string) ($change['label'] ?? '') === 'Statut'
                        && trim((string) ($change['new'] ?? '')) === 'Livré';
                });
            });

            return optional($deliveredHistory?->created_at)->format('Y-m-d H:i:s')
                ?: optional($order->updated_at)->format('Y-m-d H:i:s')
                ?: '-';
        }

        return '-';
    }

    private function depotLabel(Collection $orders): string
    {
        $label = $orders->pluck('current_depot')
            ->filter()
            ->unique()
            ->implode(' / ');

        return $label !== '' ? $label : 'Depot non defini';
    }

    private function shipperName(Collection $orders): string
    {
        $names = $orders->map(fn (Order $order) => $order->shipper?->name ?: $order->sender)
            ->filter()
            ->unique()
            ->values();

        if ($names->count() === 1) {
            return (string) $names->first();
        }

        return 'Multi-expediteurs';
    }

    private function singleShipper(Collection $orders): ?object
    {
        $shipperIds = $orders->pluck('shipper_id')
            ->filter()
            ->unique()
            ->values();

        if ($shipperIds->count() !== 1) {
            return null;
        }

        return $orders->firstWhere('shipper_id', $shipperIds->first())?->shipper;
    }

    private function qrPayload(Order $order, string $barcode): string
    {
        return implode("\n", array_filter([
            'Wassili Route',
            'BL ' . $barcode,
            'Order #' . $order->id,
            $order->client_name,
            $order->phone,
            $order->city,
            $order->address,
            $order->total !== null ? number_format((float) $order->total, 2, '.', '') . ' DT' : null,
        ]));
    }
}
