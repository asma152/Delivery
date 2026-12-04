<?php

namespace App\Http\Controllers\Admin\Integrations;

use App\Actions\Integrations\OpenIntegrationOperation;
use App\Actions\Integrations\ScanIntegrationOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Integrations\ScanIntegrationOrderRequest;
use App\Http\Requests\Integrations\UpsertIntegrationRequest;
use App\Models\Integration;
use App\Models\IntegrationOperation;
use App\Models\Order;
use App\Services\Integrations\IntegrationCatalogService;
use App\Services\Integrations\IntegrationOperationService;
use App\Services\Integrations\IntegrationPaymentImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class IntegrationController extends Controller
{
    public function __construct(
        private readonly IntegrationCatalogService $catalog,
        private readonly IntegrationOperationService $operations,
        private readonly OpenIntegrationOperation $openIntegrationOperation,
        private readonly ScanIntegrationOrder $scanIntegrationOrder,
        private readonly IntegrationPaymentImportService $paymentImport
    ) {
    }

    public function index(): View
    {
        return view('admin.integrations.index', [
            ...$this->catalog->dashboardData(),
            ...$this->catalog->formData(),
        ]);
    }

    public function create(): View
    {
        return view('admin.integrations.create', $this->catalog->formData());
    }

    public function store(UpsertIntegrationRequest $request): RedirectResponse
    {
        $this->catalog->create($request);

        return redirect()
            ->route('admin.integrations.index')
            ->with('success', 'Intégration créée avec succès.');
    }

    public function edit(Integration $integration): View
    {
        $integration->load('depots');

        return view('admin.integrations.edit', $this->catalog->formData($integration));
    }

    public function update(
        UpsertIntegrationRequest $request,
        Integration $integration
    ): RedirectResponse {
        $this->catalog->update($request, $integration);

        return redirect()
            ->route('admin.integrations.index')
            ->with('success', 'Intégration mise à jour.');
    }

    public function destroy(Integration $integration): RedirectResponse
    {
        if (!$this->catalog->canDelete($integration)) {
            return back()->withErrors(
                'Impossible de supprimer une intégration déjà utilisée. Désactivez-la à la place.'
            );
        }

        $this->catalog->delete($integration);

        return back()->with('success', 'Intégration supprimée.');
    }

    public function operations(
        Request $request,
        Integration $integration,
        string $type
    ): View {
        $this->guardType($type);

        $search = trim((string) $request->query('q', ''));
        $visibility = (string) $request->query('visibility', 'all');

        if ($type === 'payment') {
            return view('admin.integrations.operations.payment', [
                'integration' => $integration,
                'type' => $type,
                'meta' => $this->operations->typeMeta($type),
                'operations' => $this->operations
                    ->paginatedOperations($integration, $type, $search, $visibility),

                'eligibleCount' => $this->operations
                    ->eligibleOrders($integration, $type)
                    ->count(),

                'eligibleOrders' => $this->operations
                    ->eligibleOrders($integration, $type)
                    ->latest()
                    ->take(250)
                    ->get(),

                'search' => $search,
                'visibility' => $visibility,
            ]);
        }

        return view('admin.integrations.operations.index', [
            'integration' => $integration,
            'type' => $type,
            'meta' => $this->operations->typeMeta($type),

            'operations' => $this->operations
                ->paginatedOperations($integration, $type, $search, $visibility),

            'eligibleCount' => $this->operations
                ->eligibleOrders($integration, $type)
                ->count(),

            'search' => $search,
            'visibility' => $visibility,
        ]);
    }

    public function createOperation(
        Integration $integration,
        string $type
    ): RedirectResponse {
        $this->guardType($type);

        try {
            $operation = $this->openIntegrationOperation
                ->handle($integration, $type);

        } catch (RuntimeException $exception) {
            return back()->withErrors($exception->getMessage());
        }

        return redirect()
            ->route('admin.integrations.operations.scan', [
                $integration,
                $type,
                $operation
            ])
            ->with(
                'success',
                'Opération ouverte. Scannez les commandes réelles.'
            );
    }

    public function scan(
        Integration $integration,
        string $type,
        IntegrationOperation $operation
    ): View {
        $this->guardType($type);

        $this->operations
            ->ensureOpenOperation($integration, $type, $operation);

        $operation = $this->operations
            ->loadOperationDetails($operation);

        return view('admin.integrations.operations.scan', [
            'integration' => $integration,
            'type' => $type,
            'meta' => $this->operations->typeMeta($type),
            'operation' => $operation,

            'eligible' => $this->operations
                ->eligibleOrders($integration, $type)
                ->latest()
                ->take(80)
                ->get(),

            'stats' => $this->operations->operationStats($operation),
        ]);
    }

    public function scanStore(
        ScanIntegrationOrderRequest $request,
        Integration $integration,
        string $type,
        IntegrationOperation $operation
    ): RedirectResponse {
        $this->guardType($type);

        try {
            $order = $this->scanIntegrationOrder->handle(
                $integration,
                $type,
                $operation,
                (string) $request->input('barcode')
            );

        } catch (RuntimeException $exception) {
            return back()->withErrors($exception->getMessage());
        }

        return back()->with(
            'success',
            'Commande #' . $order->id . ' scannée et traitée avec données réelles.'
        );
    }

    public function removeOrder(
        Integration $integration,
        string $type,
        IntegrationOperation $operation,
        Order $order
    ): RedirectResponse {
        $this->guardType($type);

        try {
            $this->operations
                ->removeOrder($integration, $type, $operation, $order);
        } catch (RuntimeException $exception) {
            return back()->withErrors($exception->getMessage());
        }

        return back()->with(
            'success',
            "Commande retirée de l'opération."
        );
    }

    public function closeOperation(
        Integration $integration,
        string $type,
        IntegrationOperation $operation
    ): RedirectResponse {
        $this->guardType($type);

        $this->operations
            ->closeOperation($integration, $type, $operation);

        return redirect()
            ->route('admin.integrations.operations', [
                $integration,
                $type
            ])
            ->with('success', 'Opération clôturée.');
    }

    public function showOperation(
        Integration $integration,
        string $type,
        IntegrationOperation $operation
    ): View {
        $this->guardType($type);

        $this->operations
            ->matchOperation($integration, $type, $operation);

        $operation = $this->operations
            ->loadOperationDetails($operation);

        return view('admin.integrations.operations.show', [
            'integration' => $integration,
            'type' => $type,
            'meta' => $this->operations->typeMeta($type),
            'operation' => $operation,
            'stats' => $this->operations->operationStats($operation),
        ]);
    }

    public function printOperation(
        Integration $integration,
        string $type,
        IntegrationOperation $operation
    ): View {
        $this->guardType($type);

        $this->operations
            ->matchOperation($integration, $type, $operation);

        $operation = $this->operations
            ->loadOperationDetails($operation);

        return view('admin.integrations.operations.print', [
            'integration' => $integration,
            'type' => $type,
            'meta' => $this->operations->typeMeta($type),
            'operation' => $operation,
            'stats' => $this->operations->operationStats($operation),
        ]);
    }

    public function calculateOperation(
        Integration $integration,
        string $type,
        IntegrationOperation $operation
    ): RedirectResponse {
        $this->guardType($type);

        $this->operations
            ->matchOperation($integration, $type, $operation);

        $this->operations
            ->calculateOperation($operation);

        return back()->with(
            'success',
            'Calcul effectué avec succès.'
        );
    }

    public function eligible(
        Integration $integration,
        string $type
    ): View {
        $this->guardType($type);

        return view('admin.integrations.operations.eligible', [
            'integration' => $integration,
            'type' => $type,
            'meta' => $this->operations->typeMeta($type),

            'orders' => $this->operations
                ->eligibleOrders($integration, $type)
                ->with('shipper')
                ->latest()
                ->paginate(30),
        ]);
    }

    public function importPayment(
        Request $request,
        Integration $integration
    ): RedirectResponse {
        $validated = $request->validate([
            'payment_file' => [
                'required',
                'file',
                'mimes:xlsx,xls,csv',
                'max:10240'
            ],
        ]);

        try {
            $result = $this->paymentImport
                ->confirmFromFile(
                    $integration,
                    $validated['payment_file']
                );

        } catch (RuntimeException $exception) {
            return back()->withErrors($exception->getMessage());
        }

        return redirect()
            ->route('admin.integrations.operations.show', [
                $integration,
                'payment',
                $result['operation']
            ])
            ->with(
                'success',
                'Paiement confirmé : '
                . $result['matched_orders']
                . ' commande(s), montant '
                . number_format($result['total_amount'], 2)
                . ' DT.'
            );
    }

    private function guardType(string $type): void
    {
        abort_unless(
            in_array($type, IntegrationOperation::TYPES, true),
            404
        );
    }

    public function paymentCreate(Integration $integration)
    {
        $eligibleOrders = $this->operations
            ->eligibleOrders($integration, 'payment')
            ->latest('id')
            ->get();

        $operations = IntegrationOperation::query()
            ->where('integration_id', $integration->id)
            ->where('type', 'payment')
            ->latest('id')
            ->paginate(10);

        return view('admin.integrations.operations.payment_create', [
            'integration' => $integration,
            'eligibleOrders' => $eligibleOrders,
            'operations' => $operations,
            'eligibleCount' => $eligibleOrders->count(),
        ]);
    }
}
