<?php

namespace App\Http\Controllers\Admin\Runsheets;

use App\Http\Controllers\Controller;
use App\Http\Requests\Runsheets\StoreRunsheetRequest;
use App\Models\Order;
use App\Models\Runsheet;
use App\Models\User;
use App\Services\Runsheets\RunsheetWorkflowService;
use App\Support\Roles\RoleCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class RunsheetController extends Controller
{
    public function __construct(private readonly RunsheetWorkflowService $runsheetWorkflow)
    {
    }

    public function index(Request $request): View
    {
        $drivers = $this->driversQuery()
            ->orderBy('name')
            ->get(['id', 'name', 'status']);

        $availableOrders = $this->eligibleOrdersQuery()
            ->orderByDesc('created_at')
            ->get();

        $runsheetsQuery = Runsheet::query()
            ->with([
                'driver:id,name,phone,cin,vehicle_registration',
                'openedBy:id,name',
                'closedBy:id,name',
            ])
            ->withCount('orders')
            ->withCount([
                'orders as delivered_orders_count' => function ($query) {
                    $query->where('order_status', 'Livré');
                },
                'orders as returned_orders_count' => function ($query) {
                    $query->whereIn('order_status', [
                        'Retour',
                        'Retour dépôt',
                        'Retour final',
                        'Retour reçu',
                    ]);
                },
            ])
            ->withSum('orders as orders_total_amount', 'total');

        $search = trim((string) $request->string('search'));

        if ($search !== '') {
            $runsheetsQuery->where(function ($query) use ($search) {
                $numericSearch = is_numeric($search) ? (int) $search : null;

                if ($numericSearch !== null) {
                    $query->where('id', $numericSearch)
                        ->orWhereHas('orders', function ($orderQuery) use ($numericSearch) {
                            $orderQuery->where('orders.id', $numericSearch);
                        })
                        ->orWhereHas('driver', function ($driverQuery) use ($search) {
                            $driverQuery->where('name', 'like', '%' . $search . '%');
                        })
                        ->orWhereHas('openedBy', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', '%' . $search . '%');
                        });

                    return;
                }

                $query->whereHas('driver', function ($driverQuery) use ($search) {
                    $driverQuery->where('name', 'like', '%' . $search . '%');
                })->orWhereHas('openedBy', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', '%' . $search . '%');
                });
            });
        }

        if ($request->filled('status') && in_array($request->status, ['open', 'closed'], true)) {
            $runsheetsQuery->where('status', $request->status);
        }

        if ($request->filled('driver_id')) {
            $runsheetsQuery->where('driver_id', $request->integer('driver_id'));
        }

        if ($request->filled('date_from')) {
            $runsheetsQuery->whereDate('opened_at', '>=', $request->date('date_from'));
        }

        if ($request->filled('date_to')) {
            $runsheetsQuery->whereDate('opened_at', '<=', $request->date('date_to'));
        }

        $runsheets = $runsheetsQuery
            ->latest('opened_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $this->decorateRunsheets($runsheets->getCollection());

        $stats = [
            'open' => Runsheet::where('status', 'open')->count(),
            'closed' => Runsheet::where('status', 'closed')->count(),
            'ordersInProgress' => Order::where('order_status', 'En livraison')->count(),
            'valueInProgress' => Order::where('order_status', 'En livraison')->sum('total'),
        ];

        $runsheetPayload = $runsheets->getCollection()
            ->mapWithKeys(fn (Runsheet $runsheet) => [
                $runsheet->id => $this->buildRunsheetPayload($runsheet),
            ]);

        return view('admin.runsheets.index', [
            'runsheets' => $runsheets,
            'drivers' => $drivers,
            'availableOrders' => $availableOrders,
            'stats' => $stats,
            'runsheetPayload' => $runsheetPayload,
            'layoutName' => $this->layoutForUser($request->user()),
            'selectedDepot' => $this->depotForUser($request->user()),
            'appSettings' => app(\App\Services\Settings\AppSettingsService::class)->all(),
            'filters' => [
                'search' => $search,
                'status' => (string) $request->string('status'),
                'driver_id' => (string) $request->string('driver_id'),
                'date_from' => (string) $request->string('date_from'),
                'date_to' => (string) $request->string('date_to'),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $drivers = $this->driversQuery()
            ->orderBy('name')
            ->get(['id', 'name', 'status']);

        $availableOrders = $this->eligibleOrdersQuery()
            ->orderBy('city')
            ->orderByDesc('created_at')
            ->get();

        $selectedOrderIds = collect(old('order_ids', []))
            ->map(fn ($id) => (int) $id)
            ->all();

        $selectedOrders = $availableOrders
            ->whereIn('id', $selectedOrderIds)
            ->values();

        $cityStats = $availableOrders
            ->groupBy('city')
            ->map(fn ($orders, $city) => [
                'city' => $city,
                'count' => $orders->count(),
            ])
            ->sortByDesc('count')
            ->values();

        $summary = [
            'availableDepot' => $availableOrders->count(),
            'availableReturn' => Order::where('order_status', 'Retour')->count(),
            'selectedDepot' => $selectedOrders->count(),
            'selectedReturn' => 0,
        ];

        return view('admin.runsheets.create', [
            'drivers' => $drivers,
            'availableOrders' => $availableOrders,
            'selectedOrders' => $selectedOrders,
            'selectedOrderIds' => $selectedOrderIds,
            'cityStats' => $cityStats,
            'summary' => $summary,
            'layoutName' => $this->layoutForUser($request->user()),
            'selectedDepot' => $this->depotForUser($request->user()),
            'appSettings' => app(\App\Services\Settings\AppSettingsService::class)->all(),
        ]);
    }

    public function show(Request $request, Runsheet $runsheet): View
    {
        $drivers = $this->driversQuery()
            ->orderBy('name')
            ->get(['id', 'name', 'status']);

        $availableOrders = $this->eligibleOrdersQuery()
            ->orderBy('city')
            ->orderByDesc('created_at')
            ->get();

        $selectedOrderIds = collect(old('order_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();

        $selectedOrders = $availableOrders
            ->whereIn('id', $selectedOrderIds)
            ->values();

        $this->decorateRunsheets(new EloquentCollection([$runsheet]));

        return view('admin.runsheets.show', [
            'runsheet' => $runsheet,
            'drivers' => $drivers,
            'availableOrders' => $availableOrders,
            'selectedOrderIds' => $selectedOrderIds,
            'selectedOrders' => $selectedOrders,
            'outcomeOptions' => RunsheetWorkflowService::outcomeOptions(),
            'outcomeSubStatusOptions' => RunsheetWorkflowService::outcomeSubStatusOptions(),
            'layoutName' => $this->layoutForUser($request->user()),
            'selectedDepot' => $this->depotForUser($request->user()),
            'appSettings' => app(\App\Services\Settings\AppSettingsService::class)->all(),
        ]);
    }

    public function store(StoreRunsheetRequest $request): RedirectResponse
    {
        try {
            $this->runsheetWorkflow->create($request->validated());
        } catch (RuntimeException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.runsheets.index')
            ->with('success', 'Runsheet ouverte avec succes.');
    }

    public function close(Runsheet $runsheet): RedirectResponse
    {
        try {
            $this->runsheetWorkflow->close($runsheet);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Runsheet fermee avec succes.');
    }

    public function reopen(Runsheet $runsheet): RedirectResponse
    {
        try {
            $this->runsheetWorkflow->reopen($runsheet);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Runsheet rouverte avec succes.');
    }

    public function updateDriver(Request $request, Runsheet $runsheet): RedirectResponse
    {
        $validated = $request->validate([
            'driver_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        try {
            $this->runsheetWorkflow->reassignDriver($runsheet, (int) $validated['driver_id']);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Livreur de la runsheet mis a jour.');
    }

    public function addOrders(Request $request, Runsheet $runsheet): RedirectResponse
    {
        $validated = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
        ]);

        try {
            $this->runsheetWorkflow->addOrders($runsheet, $validated['order_ids']);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Commandes ajoutees a la runsheet avec succes.');
    }

    public function updateOrderStatus(Request $request, Runsheet $runsheet, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'order_status' => ['required', 'string', \Illuminate\Validation\Rule::in(collect(RunsheetWorkflowService::outcomeOptions())->pluck('value')->all())],
            'sub_status' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->runsheetWorkflow->updateOrderOutcome($runsheet, $order, $validated);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Resultat terrain enregistre avec succes.');
    }

    public function print(Runsheet $runsheet): View
    {
        $this->decorateRunsheets(new EloquentCollection([$runsheet]));

        return view('admin.runsheets.print', [
            'runsheet' => $runsheet,
        ]);
    }

    private function driversQuery(): Builder
    {
        return User::query()
            ->whereIn('role', RoleCatalog::driverPortalValues())
            ->where(function ($query) {
                $query->where('status', 'active')
                    ->orWhereNull('status');
            });
    }

    private function eligibleOrdersQuery(): Builder
    {
        return Order::query()
            ->select([
                'id',
                'client_name',
                'phone',
                'city',
                'address',
                'total',
                'package_count',
                'order_status',
                'external_barcode',
                'created_at',
            ])
            ->where('order_status', 'Au dépôt')
            ->whereDoesntHave('runsheets', function ($query) {
                $query->where('runsheets.status', 'open');
            });
    }

    private function decorateRunsheets(EloquentCollection $runsheets): void
    {
        if ($runsheets->isEmpty()) {
            return;
        }

        $deliveredStatuses = $this->deliveredStatuses();
        $returnedStatuses = $this->returnedStatuses();

        $runsheets->load([
            'driver:id,name,phone,cin,vehicle_registration',
            'openedBy:id,name',
            'closedBy:id,name',
            'orders' => function ($query) {
                $query
                    ->select([
                        'orders.id',
                        'orders.client_name',
                        'orders.phone',
                        'orders.city',
                        'orders.address',
                        'orders.total',
                        'orders.package_count',
                        'orders.quantity',
                        'orders.order_status',
                        'orders.external_barcode',
                        'orders.created_at',
                        'orders.shipper_id',
                        'orders.shipper_delivered_rate',
                        'orders.shipper_returned_rate',
                    ])
->with('shipper:id,name,phone');            },
        ]);

        $runsheets->transform(function (Runsheet $runsheet) use ($deliveredStatuses, $returnedStatuses) {
            $orders = $runsheet->orders ?? new EloquentCollection();
            $totalOrders = (int) ($runsheet->orders_count ?? $orders->count());
            $deliveredOrders = (int) ($runsheet->delivered_orders_count ?? $orders->whereIn('order_status', $deliveredStatuses)->count());
            $returnedOrders = (int) ($runsheet->returned_orders_count ?? $orders->whereIn('order_status', $returnedStatuses)->count());
            $remainingOrders = max($totalOrders - $deliveredOrders - $returnedOrders, 0);
            $nonDeliveredOrders = max($totalOrders - $deliveredOrders, 0);

            $deliveredAmount = (float) $orders
                ->filter(fn (Order $order) => in_array($order->order_status, $deliveredStatuses, true))
                ->sum('total');

            $serviceAmount = (float) $orders->sum(function (Order $order) use ($deliveredStatuses, $returnedStatuses) {
                if (in_array($order->order_status, $deliveredStatuses, true)) {
                    return (float) $order->shipper_delivered_rate;
                }

                if (in_array($order->order_status, $returnedStatuses, true)) {
                    return (float) $order->shipper_returned_rate;
                }

                return 0;
            });

            $runsheet->remaining_orders_count = $remainingOrders;
            $runsheet->non_delivered_orders_count = $nonDeliveredOrders;
            $runsheet->success_rate = $totalOrders > 0
                ? round(($deliveredOrders / $totalOrders) * 100, 1)
                : 0;
            $runsheet->delivered_amount = $deliveredAmount;
            $runsheet->service_amount = $serviceAmount;
            $runsheet->orders_total_amount = (float) ($runsheet->orders_total_amount ?? $orders->sum('total'));

            return $runsheet;
        });
    }

    private function buildRunsheetPayload(Runsheet $runsheet): array
    {
        return [
            'id' => $runsheet->id,
            'status' => $runsheet->status,
            'status_label' => $runsheet->status === 'open' ? 'Ouverte' : 'Fermee',
            'driver_id' => $runsheet->driver_id,
            'driver_name' => $runsheet->driver?->name ?? 'Non assigne',
            'opened_at' => optional($runsheet->opened_at)->format('d/m/Y H:i'),
            'opened_by' => $runsheet->openedBy?->name ?? 'Systeme',
            'closed_at' => optional($runsheet->closed_at)->format('d/m/Y H:i'),
            'closed_by' => $runsheet->closedBy?->name ?? '-',
            'notes' => $runsheet->notes,
            'orders_count' => (int) $runsheet->orders_count,
            'delivered_orders_count' => (int) $runsheet->delivered_orders_count,
            'returned_orders_count' => (int) $runsheet->returned_orders_count,
            'remaining_orders_count' => (int) $runsheet->remaining_orders_count,
            'non_delivered_orders_count' => (int) $runsheet->non_delivered_orders_count,
            'success_rate' => (float) $runsheet->success_rate,
            'orders_total_amount' => (float) $runsheet->orders_total_amount,
            'delivered_amount' => (float) $runsheet->delivered_amount,
            'service_amount' => (float) $runsheet->service_amount,
            'orders' => $runsheet->orders
                ->sortByDesc('created_at')
                ->values()
                ->map(fn (Order $order) => [
                    'id' => $order->id,
                    'client_name' => $order->client_name,
                    'shipper_name' => $order->shipper?->name ?? '-',
                    'phone' => $order->phone,
                    'city' => $order->city,
                    'address' => $order->address,
                    'total' => (float) $order->total,
                    'package_count' => (int) $order->package_count,
                    'quantity' => (int) $order->quantity,
                    'order_status' => $order->order_status,
                    'external_barcode' => $order->external_barcode,
                    'created_at' => optional($order->created_at)->format('d/m/Y H:i'),
                ])
                ->all(),
        ];
    }

    private function deliveredStatuses(): array
    {
        return ['Livré'];
    }

    private function returnedStatuses(): array
    {
        return [
            'Retour',
            'Retour dépôt',
            'Retour final',
            'Retour reçu',
        ];
    }

    private function layoutForUser(?\App\Models\User $user): string
    {
        return match ((string) ($user?->role ?? '')) {
            'chef_stock' => 'layouts.depot',
            'magasinier' => 'layouts.magasinier',
            default => 'layouts.admin',
        };
    }

    private function depotForUser(?\App\Models\User $user): ?\App\Models\Depot
    {
        if (!$user) return null;
        return \App\Models\Depot::query()
            ->where('responsible_user_id', $user->id)
            ->orWhereHas('drivers', fn ($q) => $q->where('users.id', $user->id))
            ->first();
    }
}


