<?php

namespace App\Http\Controllers\Shipper;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentOperation;
use App\Models\ReturnOperation;
use App\Services\Drivers\ShipperService;
use App\Services\Payments\PaymentOperationService;
use App\Services\Returns\ReturnWorkflowService;
use App\Services\Shipper\ShipperPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class ShipperPortalController extends Controller
{
    public function __construct(
        private readonly ShipperPortalService $portal,
        private readonly ShipperService $shippers,
        private readonly PaymentOperationService $payments,
        private readonly ReturnWorkflowService $returnWorkflow,
    ) {
    }

    public function dashboard(Request $request): View
    {
        $shipper = $request->user();

        return view('shipper.dashboard', $this->portal->dashboardData($shipper));
    }

    public function orders(Request $request): View
    {
        return view('shipper.orders.index', [
            'shipper' => $request->user(),
            ...$this->portal->ordersPageData($request->user(), $request->query(), 'all'),
        ]);
    }

    public function pendingOrders(Request $request): View
    {
        return view('shipper.orders.index', [
            'shipper' => $request->user(),
            ...$this->portal->ordersPageData($request->user(), $request->query(), 'pending'),
        ]);
    }

    public function toVerifyOrders(Request $request): View
    {
        return view('shipper.orders.index', [
            'shipper' => $request->user(),
            ...$this->portal->ordersPageData($request->user(), $request->query(), 'to_verify'),
        ]);
    }

    public function storeOrder(Request $request): RedirectResponse
    {
        $this->portal->createOrder($request->user(), $this->storeOrderPayload($request));

        return back()->with('success', 'Commande créée avec succès.');
    }

    public function updateOrder(Request $request, Order $order): RedirectResponse
    {
        $this->portal->updateOrder($request->user(), $order, $this->updateOrderPayload($request));

        return back()->with('success', 'Commande modifiée avec succès.');
    }

    public function destroyOrder(Request $request, Order $order): RedirectResponse
    {
        $this->portal->deleteOrder($request->user(), $order);

        return back()->with('success', 'Commande supprimée avec succès.');
    }

    public function payments(Request $request): View
    {
        return view('shipper.payments.index', [
            'shipper' => $request->user(),
            ...$this->portal->paymentsPageData($request->user(), $request->query()),
        ]);
    }

    public function showPayment(Request $request, PaymentOperation $payment): View
    {
        return view('shipper.payments.show', [
            'shipper' => $request->user(),
            ...$this->portal->paymentOperationDetail($request->user(), $payment),
        ]);
    }

    public function printPayment(Request $request, PaymentOperation $payment): View
    {
        return view('admin.payments.print', $this->portal->paymentPrintData($request->user(), $payment));
    }

    public function exportPayment(Request $request, PaymentOperation $payment): StreamedResponse
    {
        $operation = $this->portal->paymentOperationDetail($request->user(), $payment)['operation'];
        $filename = sprintf('paiement-expediteur-%s_%s.csv', $operation->id, now()->format('d-m-Y'));

        return response()->streamDownload(function () use ($operation): void {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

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
                'Source',
                'Created At',
                'Delivered At',
            ]);

            foreach ($operation->orders as $order) {
                fputcsv($handle, [
                    $order->id,
                    $order->external_barcode ?: str_pad((string) $order->id, 10, '0', STR_PAD_LEFT),
                    $order->client_name,
                    $order->phone,
                    $order->address,
                    $order->order_status,
                    $order->content,
                    $order->notes,
                    $order->payment_status,
                    number_format((float) $order->total, 2, '.', ''),
                    $order->city,
                    $order->integration_barcode,
                    $order->external_barcode,
                    $order->integration_id || filled($order->integration_barcode) || filled($order->integration_name)
                        ? 'Integration'
                        : 'Portail expediteur',
                    optional($order->created_at)->toIso8601String(),
                    $order->order_status === 'Livre' ? optional($order->updated_at)->toIso8601String() : null,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function acceptPayment(Request $request, PaymentOperation $payment): RedirectResponse
    {
        try {
            $this->payments->acceptByShipper($payment, $request->user());
        } catch (\RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Lot paiement accepte et cloture avec succes.');
    }

    public function returns(Request $request): View
    {
        return view('shipper.returns.index', [
            'shipper' => $request->user(),
            ...$this->portal->returnsPageData($request->user()),
        ]);
    }

    public function receiveReturn(Request $request, ReturnOperation $returnOperation): RedirectResponse
    {
        // Security: ensure this return operation belongs to the authenticated shipper
        abort_unless($returnOperation->shipper_id === $request->user()->id, 403);

        try {
            $this->returnWorkflow->receive($returnOperation);
        } catch (\RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Retour #RET-' . str_pad($returnOperation->id, 4, '0', STR_PAD_LEFT) . ' confirmé comme reçu.');
    }

    private function storeOrderPayload(Request $request): array
    {
        $validated = $request->validate([
            'client_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'city' => ['required', 'string', 'max:120'],
            'locality' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'quantity' => ['required', 'integer', 'min:1'],
            'total' => ['required', 'numeric', 'min:0'],
            'package_count' => ['required', 'integer', 'min:1'],
            'items_count' => ['nullable', 'integer', 'min:1'],
            'content' => ['required', 'string', 'max:1000'],
            'package_type' => ['required', 'string', 'max:50'],
            'package_price' => ['nullable', 'numeric', 'min:0'],
            'internal_reference' => ['nullable', 'string', 'max:120'],
            'external_barcode' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1200'],
            'private_note' => ['nullable', 'string', 'max:1200'],
            'allow_open' => ['nullable', 'boolean'],
            'fragile' => ['nullable', 'boolean'],
            'free_delivery' => ['nullable', 'boolean'],
            'multi_package' => ['nullable', 'boolean'],
        ]);

        foreach (['allow_open', 'fragile', 'free_delivery', 'multi_package'] as $field) {
            $validated[$field] = $request->boolean($field);
        }

        $validated['items_count'] = $validated['items_count'] ?? 1;

        return $validated;
    }

    private function updateOrderPayload(Request $request): array
    {
        return $request->validate([
            'total' => ['required', 'numeric', 'min:0'],
        ]);
    }
}
