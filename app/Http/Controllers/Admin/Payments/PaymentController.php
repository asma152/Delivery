<?php

namespace App\Http\Controllers\Admin\Payments;

use App\Http\Controllers\Controller;
use App\Models\PaymentOperation;
use App\Services\Payments\PaymentOperationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentOperationService $payments
    ) {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $query = PaymentOperation::query()
            ->with([
                'shipper:id,name,email,phone',
                'openedBy:id,name',
                'closedBy:id,name',
            ])
            ->withCount('orders')
            ->latest('opened_at')
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                if (ctype_digit($search)) {
                    $q->orWhere('id', (int) $search);
                }

                $q->orWhere('shipper_name', 'like', "%{$search}%")
                    ->orWhereHas('orders', function ($orders) use ($search) {
                        $orders->where('client_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('external_barcode', 'like', "%{$search}%");

                        if (ctype_digit($search)) {
                            $orders->orWhere('orders.id', (int) $search);
                        }
                    });
            });
        }

        return view('admin.payments.index', [
            'operations' => $query
                ->paginate(10)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        $shipperId = $request->integer('shipper_id') ?: null;

        $orders = $shipperId
            ? $this->payments
                ->eligibleOrders($shipperId)
                ->latest()
                ->get()
            : collect();

        return view('admin.payments.create', [
            'shippers' => $this->payments->shippers(),
            'selectedShipperId' => $shipperId,
            'orders' => $orders,
            'summary' => $this->payments->summary($orders),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shipper_id' => ['required', 'integer', 'exists:users,id'],
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $operation = $this->payments->create(
                (int) $validated['shipper_id'],
                $validated['order_ids'],
                $validated['notes'] ?? null
            );
        } catch (RuntimeException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.payments.show', $operation)
            ->with('success', 'Operation paiement creee avec succes.');
    }

    public function show(PaymentOperation $payment): View
    {
        $payment->load([
            'shipper',
            'openedBy',
            'closedBy',
            'orders',
        ]);

        $paidOrders = $payment->orders
            ->where('payment_status', 'Payé')
            ->values();

        $pendingOrders = $payment->orders
            ->where('payment_status', '!=', 'Payé')
            ->values();

        return view('admin.payments.show', [
            'operation' => $payment,
            'paidOrders' => $paidOrders,
            'pendingOrders' => $pendingOrders,
        ]);
    }

    public function print(PaymentOperation $payment): View
    {
        $payment->load([
            'shipper',
            'openedBy',
            'orders',
        ]);

        return view('admin.payments.print', [
            'operation' => $payment,
        ]);
    }

    public function reopen(PaymentOperation $payment): RedirectResponse
    {
        try {
            $this->payments->reopen($payment);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with(
            'success',
            'Operation paiement rouverte.'
        );
    }

    public function close(PaymentOperation $payment): RedirectResponse
    {
        try {
            $this->payments->close($payment);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with(
            'success',
            'Operation paiement fermee.'
        );
    }

    public function export(PaymentOperation $payment): StreamedResponse
    {
        $payment->load('orders');

        $fileName = 'paiement_' .
            $payment->id .
            '_' .
            now()->format('Ymd_His') .
            '.csv';

        return response()->streamDownload(function () use ($payment) {
            $handle = fopen('php://output', 'wb');

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Order ID',
                'Barcode',
                'Name',
                'Phone',
                'Address',
                'Status',
                'Content',
                'Note',
                'Payment Status',
                'Total',
                'City',
                'Integration Barcode',
                'External Barcode',
                'Created At',
                'Delivered At',
            ], ';');

            foreach ($payment->orders as $order) {
                fputcsv($handle, [
                    $order->id,
                    $order->external_barcode,
                    $order->client_name,
                    $order->phone,
                    $order->address,
                    $order->order_status,
                    $order->content,
                    $order->private_note,
                    $order->payment_status,
                    $order->total,
                    $order->city,
                    $order->integration_barcode,
                    $order->external_barcode,
                    optional($order->created_at)->toIso8601String(),
                    optional($order->updated_at)->toIso8601String(),
                ], ';');
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
