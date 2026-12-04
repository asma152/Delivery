<?php

namespace App\Http\Controllers\Admin\Returns;

use App\Http\Controllers\Controller;
use App\Http\Requests\Returns\StoreReturnOperationRequest;
use App\Models\Order;
use App\Models\OrderHistory;
use App\Models\ReturnOperation;
use App\Models\User;
use App\Services\Returns\ReturnWorkflowService;
use App\Support\Roles\RoleCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReturnController extends Controller
{
    public function __construct(private readonly ReturnWorkflowService $returnWorkflow)
    {
    }

    public function index(Request $request): View
    {
        $shippers = $this->availableShippers();

        $query = ReturnOperation::query()
            ->with([
                'shipper:id,name,phone',
                'openedBy:id,name',
                'closedBy:id,name',
                'receivedBy:id,name',
            ])
            ->withCount('orders')
            ->withCount([
                'orders as received_orders_count' => function ($orderQuery) {
                    $orderQuery->where('order_status', 'Retour reçu');
                },
            ])
            ->withSum('orders as orders_total_amount', 'total');

        $search = trim((string) $request->string('search'));

        if ($search !== '') {
            $query->where(function ($operationQuery) use ($search) {
                $numericSearch = is_numeric($search) ? (int) $search : null;

                if ($numericSearch !== null) {
                    $operationQuery->where('id', $numericSearch)
                        ->orWhereHas('orders', function ($orderQuery) use ($numericSearch) {
                            $orderQuery->where('orders.id', $numericSearch);
                        })
                        ->orWhere('shipper_name', 'like', '%' . $search . '%')
                        ->orWhereHas('shipper', function ($shipperQuery) use ($search) {
                            $shipperQuery->where('name', 'like', '%' . $search . '%');
                        })
                        ->orWhereHas('openedBy', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', '%' . $search . '%');
                        });

                    return;
                }

                $operationQuery->where('shipper_name', 'like', '%' . $search . '%')
                    ->orWhereHas('shipper', function ($shipperQuery) use ($search) {
                        $shipperQuery->where('name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('openedBy', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($request->filled('status') && in_array($request->status, ['open', 'closed', 'received'], true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('shipper_id')) {
            $query->where('shipper_id', $request->integer('shipper_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('opened_at', '>=', $request->date('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('opened_at', '<=', $request->date('date_to'));
        }

        $returnOperations = $query
            ->latest('opened_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $returnOperations->getCollection()->transform(function (ReturnOperation $operation) {
            return $this->decorateOperationSummary($operation);
        });

        $stats = [
            'open' => ReturnOperation::where('status', 'open')->count(),
            'closed' => ReturnOperation::where('status', 'closed')->count(),
            'received' => ReturnOperation::where('status', 'received')->count(),
            'ordersPending' => $this->eligibleOrdersQuery()->count(),
        ];

        return view('admin.returns.index', [
            'returnOperations' => $returnOperations,
            'shippers' => $shippers,
            'stats' => $stats,
            'filters' => [
                'search' => $search,
                'status' => (string) $request->string('status'),
                'shipper_id' => (string) $request->string('shipper_id'),
                'date_from' => (string) $request->string('date_from'),
                'date_to' => (string) $request->string('date_to'),
            ],
            'exportColumns' => $this->exportColumnLabels(),
        ]);
    }

    public function create(): View
    {
        $availableOrders = $this->eligibleOrdersQuery()
            ->orderBy('shipper_id')
            ->orderByDesc('created_at')
            ->get();

        $shippers = $this->availableShippers();

        $selectedOrderIds = collect(old('order_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();

        $selectedOrders = $availableOrders
            ->whereIn('id', $selectedOrderIds)
            ->values();

        $summary = [
            'availableReturn' => $availableOrders->where('order_status', 'Retour')->count(),
            'availableDepot' => $availableOrders->where('order_status', 'Retour dépôt')->count(),
            'selectedReturn' => $selectedOrders->where('order_status', 'Retour')->count(),
            'selectedDepot' => $selectedOrders->where('order_status', 'Retour dépôt')->count(),
        ];

        return view('admin.returns.create', [
            'shippers' => $shippers,
            'availableOrders' => $availableOrders,
            'selectedOrderIds' => $selectedOrderIds,
            'selectedShipperId' => (string) old('shipper_id'),
            'summary' => $summary,
        ]);
    }

    public function store(StoreReturnOperationRequest $request): RedirectResponse
    {
        try {
            $this->returnWorkflow->create($request->validated());
        } catch (RuntimeException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.returns.index')
            ->with('success', 'Operation retour ouverte avec succes.');
    }

    public function show(ReturnOperation $returnOperation): View
    {
        $this->loadOperationDetails($returnOperation);

        $unprocessedOrders = $returnOperation->orders
            ->filter(fn (Order $order) => $order->order_status !== 'Retour reçu')
            ->values();

        $returnedOrders = $returnOperation->orders
            ->filter(fn (Order $order) => $order->order_status === 'Retour reçu')
            ->values();

        $summary = [
            'unprocessed_count' => $unprocessedOrders->count(),
            'unprocessed_total' => (float) $unprocessedOrders->sum('total'),
            'returned_count' => $returnedOrders->count(),
            'returned_total' => (float) $returnedOrders->sum('total'),
            'all_orders_count' => $returnOperation->orders->count(),
            'all_orders_total' => (float) $returnOperation->orders->sum('total'),
        ];

        return view('admin.returns.show', [
            'returnOperation' => $returnOperation,
            'unprocessedOrders' => $unprocessedOrders,
            'returnedOrders' => $returnedOrders,
            'summary' => $summary,
        ]);
    }

    public function print(ReturnOperation $returnOperation): View
    {
        $this->loadOperationDetails($returnOperation);

        $depotLabel = $returnOperation->orders
            ->pluck('current_depot')
            ->filter()
            ->unique()
            ->implode(' / ');

        return view('admin.returns.print', [
            'returnOperation' => $returnOperation,
            'depotLabel' => $depotLabel !== '' ? $depotLabel : 'Depot non defini',
        ]);
    }

    public function export(Request $request, ReturnOperation $returnOperation): StreamedResponse
    {
        $validated = $request->validate([
            'columns' => ['required', 'array', 'min:1'],
            'columns.*' => ['string'],
        ]);

        $columnsMap = $this->exportColumns();
        $columns = collect($validated['columns'])
            ->filter(fn ($column) => isset($columnsMap[$column]))
            ->values();

        if ($columns->isEmpty()) {
            return back()->with('error', 'Selectionnez au moins une colonne a exporter.');
        }

        $this->loadOperationDetails($returnOperation);
        $orders = $returnOperation->orders;

        $fileName = sprintf(
            'retour_%s_%s.csv',
            $returnOperation->id,
            now()->format('Ymd_His')
        );

        return response()->streamDownload(function () use ($orders, $columns, $columnsMap) {
            $handle = fopen('php://output', 'wb');

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $columns->map(fn ($column) => $columnsMap[$column]['label'])->all(), ';');

            foreach ($orders as $order) {
                $row = $columns->map(function ($column) use ($columnsMap, $order) {
                    return $columnsMap[$column]['value']($order);
                })->all();

                fputcsv($handle, $row, ';');
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function close(ReturnOperation $returnOperation): RedirectResponse
    {
        try {
            $this->returnWorkflow->close($returnOperation);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Operation retour fermee avec succes.');
    }

    public function receive(ReturnOperation $returnOperation): RedirectResponse
    {
        try {
            $this->returnWorkflow->receive($returnOperation);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Operation retour marquee comme recue.');
    }

    public function reopen(ReturnOperation $returnOperation): RedirectResponse
    {
        try {
            $this->returnWorkflow->reopen($returnOperation);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Operation retour rouverte avec succes.');
    }

    private function shipperQuery(): Builder
    {
        return User::query()
            ->whereIn('role', RoleCatalog::shipperPortalValues())
            ->where(function ($query) {
                $query->where('status', 'active')
                    ->orWhereNull('status');
            });
    }

    private function availableShippers(): EloquentCollection
    {
        return $this->shipperQuery()
            ->withCount([
                'shipperOrders as eligible_return_orders_count' => function ($orderQuery) {
                    $this->applyEligibleOrdersScope($orderQuery);
                },
            ])
            ->orderByDesc('eligible_return_orders_count')
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);
    }

    private function eligibleOrdersQuery(?int $shipperId = null): Builder
    {
        $query = Order::query()
            ->select([
                'id',
                'client_name',
                'phone',
                'city',
                'address',
                'content',
                'notes',
                'private_note',
                'total',
                'package_count',
                'order_status',
                'sub_status',
                'external_barcode',
                'integration_barcode',
                'payment_status',
                'current_depot',
                'shipper_id',
                'created_at',
                'updated_at',
            ])
            ->with('shipper:id,name,phone')
            ->whereNotNull('shipper_id');

        $this->applyEligibleOrdersScope($query);

        if ($shipperId !== null) {
            $query->where('shipper_id', $shipperId);
        }

        return $query;
    }

    private function applyEligibleOrdersScope(Builder $query): void
    {
        $query->whereIn('order_status', ['Retour', 'Retour dépôt'])
            ->whereDoesntHave('returnOperations', function ($returnQuery) {
                $returnQuery->whereIn('return_operations.status', ['open', 'closed']);
            });
    }

    private function decorateOperationSummary(ReturnOperation $operation): ReturnOperation
    {
        $ordersCount = (int) ($operation->orders_count ?? 0);
        $receivedCount = (int) ($operation->received_orders_count ?? 0);

        $operation->pending_orders_count = max($ordersCount - $receivedCount, 0);
        $operation->display_shipper_name = $operation->shipper?->name ?: ($operation->shipper_name ?: 'Expediteur inconnu');
        $operation->orders_total_amount = (float) ($operation->orders_total_amount ?? 0);

        return $operation;
    }

    private function loadOperationDetails(ReturnOperation $returnOperation): void
    {
        $returnOperation->load([
            'shipper:id,name,email,phone,address',
            'openedBy:id,name',
            'closedBy:id,name',
            'receivedBy:id,name',
            'orders' => function ($orderQuery) {
                $orderQuery
                    ->select([
                        'orders.id',
                        'orders.client_name',
                        'orders.phone',
                        'orders.city',
                        'orders.address',
                        'orders.content',
                        'orders.notes',
                        'orders.private_note',
                        'orders.payment_status',
                        'orders.total',
                        'orders.package_count',
                        'orders.order_status',
                        'orders.sub_status',
                        'orders.external_barcode',
                        'orders.integration_barcode',
                        'orders.current_depot',
                        'orders.shipper_id',
                        'orders.created_at',
                        'orders.updated_at',
                    ])
                    ->with('shipper:id,name,email,phone,address')
                    ->latest('orders.updated_at')
                    ->latest('orders.id');
            },
        ]);

        $returnOperation->orders = $returnOperation->orders->values();
        $returnOperation->orders_count = $returnOperation->orders->count();
        $returnOperation->received_orders_count = $returnOperation->orders
            ->where('order_status', 'Retour reçu')
            ->count();
        $returnOperation->pending_orders_count = max(
            $returnOperation->orders_count - $returnOperation->received_orders_count,
            0
        );
        $returnOperation->orders_total_amount = (float) $returnOperation->orders->sum('total');
        $returnOperation->display_shipper_name = $returnOperation->shipper?->name
            ?: ($returnOperation->shipper_name ?: 'Expediteur inconnu');
    }

    private function logOrderHistory(
        Order $order,
        string $action,
        string $title,
        string $description,
        array $fieldChanges = []
    ): void {
        OrderHistory::create([
            'order_id' => $order->id,
            'actor_id' => auth()->id(),
            'action' => $action,
            'title' => $title,
            'description' => $description,
            'field_changes' => $fieldChanges,
            'private_note' => null,
        ]);
    }

    private function exportColumnLabels(): array
    {
        return collect($this->exportColumns())
            ->map(fn ($column) => $column['label'])
            ->all();
    }

    private function exportColumns(): array
    {
        return [
            'order_id' => [
                'label' => 'Order ID',
                'value' => fn (Order $order) => $order->id,
            ],
            'barcode' => [
                'label' => 'Barcode',
                'value' => fn (Order $order) => $order->external_barcode ?: '-',
            ],
            'integration_barcode' => [
                'label' => 'Integration Barcode',
                'value' => fn (Order $order) => $order->integration_barcode ?: '-',
            ],
            'name' => [
                'label' => 'Name',
                'value' => fn (Order $order) => $order->client_name ?: '-',
            ],
            'phone' => [
                'label' => 'Phone',
                'value' => fn (Order $order) => $order->phone ?: '-',
            ],
            'address' => [
                'label' => 'Address',
                'value' => fn (Order $order) => $order->address ?: '-',
            ],
            'city' => [
                'label' => 'City',
                'value' => fn (Order $order) => $order->city ?: '-',
            ],
            'content' => [
                'label' => 'Content',
                'value' => fn (Order $order) => $order->content ?: '-',
            ],
            'status' => [
                'label' => 'Status',
                'value' => fn (Order $order) => $order->order_status ?: '-',
            ],
            'sub_status' => [
                'label' => 'Sub Status',
                'value' => fn (Order $order) => $order->sub_status ?: '-',
            ],
            'payment_status' => [
                'label' => 'Payment Status',
                'value' => fn (Order $order) => $order->payment_status ?: '-',
            ],
            'total' => [
                'label' => 'Total',
                'value' => fn (Order $order) => number_format((float) $order->total, 2, '.', ''),
            ],
            'note' => [
                'label' => 'Note',
                'value' => fn (Order $order) => $order->notes ?: '-',
            ],
            'source' => [
                'label' => 'Source',
                'value' => fn (Order $order) => $order->shipper?->name ?: '-',
            ],
            'created_at' => [
                'label' => 'Created At',
                'value' => fn (Order $order) => optional($order->created_at)->format('d/m/Y H:i') ?: '-',
            ],
            'updated_at' => [
                'label' => 'Updated At',
                'value' => fn (Order $order) => optional($order->updated_at)->format('d/m/Y H:i') ?: '-',
            ],
        ];
    }
}



