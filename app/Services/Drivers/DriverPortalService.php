<?php

namespace App\Services\Drivers;

use App\Models\IzoNetworkPost;
use App\Models\Order;
use App\Models\Runsheet;
use App\Models\User;
use App\Services\Integrations\IntegrationCatalogService;
use App\Services\Runsheets\RunsheetWorkflowService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;

class DriverPortalService
{
    public function dashboardData(User $driver): array
    {
        $driver->loadMissing('depots:id,name,code');

        $activeRunsheet = $this->activeRunsheetFor($driver);

        $recentRunsheets = $this->runsheetsQuery($driver)
            ->latest('opened_at')
            ->latest('id')
            ->limit(4)
            ->get();

        $this->decorateRunsheets($recentRunsheets, $driver);

        if ($activeRunsheet) {
            $recentRunsheets = $recentRunsheets
                ->reject(fn (Runsheet $runsheet) => $runsheet->id === $activeRunsheet->id)
                ->values();
        }

        $allRunsheets = $this->runsheetsQuery($driver)->get();
        $this->decorateRunsheets($allRunsheets, $driver);

        $todayOrders = $this->todayOrdersFor($driver);
        $operationalOrders = $activeRunsheet?->orders instanceof EloquentCollection
            ? $activeRunsheet->orders
            : $todayOrders;
        $izoNetworkPosts = $this->izoNetworkPosts();

        return [
            'driver' => $driver,
            'activeRunsheet' => $activeRunsheet,
            'recentRunsheets' => $recentRunsheets,
            'summary' => $this->runsheetSummary($driver, $activeRunsheet),
            'todaySummary' => $this->dailySummary($driver, $todayOrders),
            'timeline' => $this->timelineFor($activeRunsheet),
            'dashboardTimeline' => $this->dashboardTimeline($driver),
            'historyStats' => $this->aggregateRunsheetStats($allRunsheets),
            'weeklyPerformance' => $this->weeklyPerformance($driver),
            'hourlyDeliveries' => $this->hourlyDeliveries($driver),
            'nextOrder' => $this->nextOrder($operationalOrders),
            'mapOrders' => $this->mapOrders($operationalOrders),
            'cityPerformance' => $this->cityPerformance($operationalOrders),
            'outcomeOptions' => $this->outcomeOptions(),
            'outcomeSubStatusOptions' => RunsheetWorkflowService::outcomeSubStatusOptions(),
            'izoNetworkPosts' => $izoNetworkPosts,
            'primaryIzoPost' => $izoNetworkPosts->first(),
        ];
    }

    public function currentRunsheetData(User $driver): array
    {
        $driver->loadMissing('depots:id,name,code');

        // Toutes les runsheets ouvertes (pas seulement la dernière)
        $pendingRunsheets = $this->pendingRunsheetsFor($driver);

        // Runsheet "active" = la plus récente parmi les ouvertes (pour rétrocompatibilité)
        $runsheet = $pendingRunsheets->first();

        $recentRunsheets = $this->runsheetsQuery($driver)
            ->where('status', 'closed')
            ->latest('closed_at')
            ->latest('id')
            ->limit(3)
            ->get();

        $this->decorateRunsheets($recentRunsheets, $driver);

        return [
            'driver'               => $driver,
            'runsheet'             => $runsheet,
            'pendingRunsheets'     => $pendingRunsheets,   // TOUTES les runsheets en attente
            'recentRunsheets'      => $recentRunsheets,    // Les 3 dernières clôturées
            'summary'              => $this->runsheetSummary($driver, $runsheet),
            'timeline'             => $this->timelineFor($runsheet),
            'outcomeOptions'       => $this->outcomeOptions(),
            'outcomeSubStatusOptions' => RunsheetWorkflowService::outcomeSubStatusOptions(),
            'pageMode'             => 'current',
        ];
    }

    /**
     * Retourne toutes les runsheets ouvertes (en attente) du livreur,
     * ordonnées de la plus récente à la plus ancienne.
     */
    private function pendingRunsheetsFor(User $driver): EloquentCollection
    {
        $runsheets = $this->runsheetsQuery($driver)
            ->where('status', 'open')
            ->latest('opened_at')
            ->latest('id')
            ->get();

        $this->decorateRunsheets($runsheets, $driver);

        return $runsheets;
    }

    public function runsheetDetailsData(User $driver, Runsheet $runsheet): array
    {
        $driver->loadMissing('depots:id,name,code');

        $runsheet = $this->runsheetsQuery($driver)->whereKey($runsheet->id)->firstOrFail();

        $this->decorateRunsheets(new EloquentCollection([$runsheet]), $driver);

        return [
            'driver' => $driver,
            'runsheet' => $runsheet,
            'recentRunsheets' => $this->recentRunsheetsFor($driver, $runsheet->id),
            'summary' => $this->runsheetSummary($driver, $runsheet),
            'timeline' => $this->timelineFor($runsheet),
            'outcomeOptions' => $this->outcomeOptions(),
            'outcomeSubStatusOptions' => RunsheetWorkflowService::outcomeSubStatusOptions(),
            'pageMode' => 'history',
        ];
    }

    public function historyData(User $driver, array $filters = []): array
    {
        $driver->loadMissing('depots:id,name,code');

        $filters = [
            'search' => trim((string) ($filters['search'] ?? '')),
            'date_from' => $filters['date_from'] ?? null,
            'date_to' => $filters['date_to'] ?? null,
            'status' => $filters['status'] ?? null,
            'depot' => trim((string) ($filters['depot'] ?? '')),
        ];

        $baseQuery = $this->applyHistoryFilters($this->runsheetsQuery($driver), $filters);
        $statsQuery = $this->applyHistoryFilters($this->runsheetsQuery($driver), $filters);

        /** @var LengthAwarePaginator $runsheets */
        $runsheets = $baseQuery
            ->latest('opened_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $this->decorateRunsheets($runsheets->getCollection(), $driver);

        $allFiltered = $statsQuery->get();
        $this->decorateRunsheets($allFiltered, $driver);

        return [
            'driver' => $driver,
            'runsheets' => $runsheets,
            'historyStats' => $this->aggregateRunsheetStats($allFiltered),
            'filters' => $filters,
            'depotOptions' => $this->depotOptionsFor($driver, $allFiltered),
        ];
    }

    public function historyExportRows(User $driver, array $filters = []): EloquentCollection
    {
        $driver->loadMissing('depots:id,name,code');

        $query = $this->applyHistoryFilters($this->runsheetsQuery($driver), [
            'search' => trim((string) ($filters['search'] ?? '')),
            'date_from' => $filters['date_from'] ?? null,
            'date_to' => $filters['date_to'] ?? null,
            'status' => $filters['status'] ?? null,
            'depot' => trim((string) ($filters['depot'] ?? '')),
        ]);

        $runsheets = $query
            ->latest('opened_at')
            ->latest('id')
            ->get();

        $this->decorateRunsheets($runsheets, $driver);

        return $runsheets;
    }

    public function driverOwnsRunsheet(User $driver, Runsheet $runsheet): bool
    {
        return (int) $runsheet->driver_id === (int) $driver->id;
    }

    public function outcomeOptions(): array
    {
        return RunsheetWorkflowService::driverOutcomeOptions();
    }

    public function routeMapData(User $driver): array
    {
        $driver->loadMissing('depots:id,name,code,location');

        $runsheet = $this->activeRunsheetFor($driver);
        $orders = $runsheet?->orders instanceof EloquentCollection
            ? $runsheet->orders
            : new EloquentCollection();
        $routeOrders = $this->routeOrders($orders);

        return [
            'driver' => $driver,
            'runsheet' => $runsheet,
            'routeOrders' => $routeOrders,
            'depotPosition' => $this->depotPositionFor($driver, $runsheet),
            'previewableStops' => count(array_filter($routeOrders, fn (array $order) => $order['latitude'] !== null && $order['longitude'] !== null)),
            'missingPreviewStops' => count(array_filter($routeOrders, fn (array $order) => $order['latitude'] === null || $order['longitude'] === null)),
        ];
    }

    private function activeRunsheetFor(User $driver): ?Runsheet
    {
        $runsheet = $this->runsheetsQuery($driver)
            ->where('status', 'open')
            ->latest('opened_at')
            ->latest('id')
            ->first();

        if ($runsheet) {
            $this->decorateRunsheets(new EloquentCollection([$runsheet]), $driver);
        }

        return $runsheet;
    }

    private function recentRunsheetsFor(User $driver, ?int $excludeRunsheetId = null): EloquentCollection
    {
        $runsheets = $this->runsheetsQuery($driver)
            ->when($excludeRunsheetId, fn (Builder $query) => $query->whereKeyNot($excludeRunsheetId))
            ->latest('opened_at')
            ->latest('id')
            ->limit(3)
            ->get();

        $this->decorateRunsheets($runsheets, $driver);

        return $runsheets;
    }

    private function runsheetsQuery(User $driver): Builder
    {
        return Runsheet::query()
            ->where('driver_id', $driver->id)
            ->with([
                'driver:id,name,phone,vehicle_registration',
                'openedBy:id,name',
                'closedBy:id,name',
            ])
            ->withCount('orders')
            ->withCount([
                'orders as delivered_orders_count' => fn ($query) => $query->whereIn('order_status', $this->deliveredStatuses()),
                'orders as returned_orders_count' => fn ($query) => $query->whereIn('order_status', $this->returnedStatuses()),
            ])
            ->withSum('orders as orders_total_amount', 'total');
    }

    private function applyHistoryFilters(Builder $query, array $filters): Builder
    {
        if (($filters['search'] ?? '') !== '') {
            $search = $filters['search'];

            $query->where(function (Builder $builder) use ($search) {
                $builder
                    ->where('id', 'like', '%' . $search . '%')
                    ->orWhere('notes', 'like', '%' . $search . '%')
                    ->orWhereHas('orders', function (Builder $ordersQuery) use ($search) {
                        $ordersQuery
                            ->where('client_name', 'like', '%' . $search . '%')
                            ->orWhere('external_barcode', 'like', '%' . $search . '%')
                            ->orWhere('city', 'like', '%' . $search . '%')
                            ->orWhere('current_depot', 'like', '%' . $search . '%');
                    });
            });
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('opened_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('opened_at', '<=', $filters['date_to']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['depot'])) {
            $query->whereHas('orders', fn (Builder $ordersQuery) => $ordersQuery->where('current_depot', $filters['depot']));
        }

        return $query;
    }

    private function decorateRunsheets(EloquentCollection $runsheets, ?User $driver = null): void
    {
        if ($runsheets->isEmpty()) {
            return;
        }

        $deliveredStatuses = $this->deliveredStatuses();
        $returnedStatuses = $this->returnedStatuses();

        $driverDepotLabel = $driver?->depots?->pluck('code')->filter()->first()
            ?: $driver?->depots?->pluck('name')->filter()->first()
            ?: 'IZO-1';

        $select = [
            'orders.id',
            'orders.client_name',
            'orders.phone',
            'orders.city',
            'orders.address',
            'orders.total',
            'orders.package_count',
            'orders.quantity',
            'orders.order_status',
            'orders.sub_status',
            'orders.external_barcode',
            'orders.created_at',
            'orders.updated_at',
            'orders.shipper_id',
            'orders.shipper_delivered_rate',
            'orders.shipper_returned_rate',
            'orders.current_depot',
        ];

        if (Schema::hasColumn('orders', 'locality')) {
            $select[] = 'orders.locality';
        }

        if (Schema::hasColumn('orders', 'latitude')) {
            $select[] = 'orders.latitude';
        }

        if (Schema::hasColumn('orders', 'longitude')) {
            $select[] = 'orders.longitude';
        }

        $runsheets->load([
            'orders' => fn ($query) => $query->select($select)->with('shipper:id,name,phone'),
        ]);

        $runsheets->transform(function (Runsheet $runsheet) use ($deliveredStatuses, $returnedStatuses, $driverDepotLabel) {
            $orders = $runsheet->orders ?? new EloquentCollection();

            $orders->each(function (Order $order) {
                $order->driver_outcome_value = RunsheetWorkflowService::driverOutcomeValueFor(
                    (string) $order->order_status,
                    (string) $order->sub_status
                );
            });

            $totalOrders = (int) ($runsheet->orders_count ?? $orders->count());
            $deliveredOrders = (int) ($runsheet->delivered_orders_count ?? $orders->whereIn('order_status', $deliveredStatuses)->count());
            $returnedOrders = (int) ($runsheet->returned_orders_count ?? $orders->whereIn('order_status', $returnedStatuses)->count());
            $treatedOrders = $deliveredOrders + $returnedOrders;

            $runsheet->remaining_orders_count = max($totalOrders - $treatedOrders, 0);
            $runsheet->failed_orders_count = $returnedOrders;
            $runsheet->success_rate = $treatedOrders > 0 ? round(($deliveredOrders / $treatedOrders) * 100, 1) : 0;
            $runsheet->progress_rate = $totalOrders > 0 ? (int) round(($treatedOrders / $totalOrders) * 100) : 0;

            $runsheet->delivered_amount = (float) $orders
                ->filter(fn (Order $order) => in_array((string) $order->order_status, $deliveredStatuses, true))
                ->sum('total');

            $runsheet->orders_total_amount = (float) ($runsheet->orders_total_amount ?? $orders->sum('total'));
            $runsheet->display_depot = (string) ($orders->pluck('current_depot')->filter()->first() ?: $driverDepotLabel);

            return $runsheet;
        });
    }

    private function todayOrdersFor(User $driver): EloquentCollection
    {
        return Order::query()
            ->whereHas('runsheets', fn ($query) => $query->where('driver_id', $driver->id))
            ->whereDate('updated_at', today())
            ->latest('updated_at')
            ->get(['orders.*']);
    }

    private function runsheetSummary(User $driver, ?Runsheet $runsheet): array
    {
        $orders = $runsheet?->orders instanceof EloquentCollection
            ? $runsheet->orders
            : new EloquentCollection();
        $metrics = $this->metricsForOrders($orders);

        return [
            'total_runsheets' => Runsheet::query()->where('driver_id', $driver->id)->count(),
            'open_runsheets' => Runsheet::query()->where('driver_id', $driver->id)->where('status', 'open')->count(),
            'closed_runsheets' => Runsheet::query()->where('driver_id', $driver->id)->where('status', 'closed')->count(),
            'total_orders' => $metrics['total_orders'],
            'today_orders' => $metrics['total_orders'],
            'active_orders' => $metrics['active_orders'],
            'pending_orders' => $metrics['pending_orders'],
            'delivered_orders' => $metrics['delivered_orders'],
            'remaining_orders' => $metrics['remaining_orders'],
            'failed_orders' => $metrics['failed_orders'],
            'success_rate' => $metrics['success_rate'],
            'progress_rate' => $metrics['progress_rate'],
            'distance_km' => 0,
            'display_depot' => (string) ($runsheet->display_depot ?? ($driver->depots->pluck('code')->filter()->first() ?: 'IZO-1')),
            'orders_total_amount' => $metrics['orders_total_amount'],
            'delivered_amount' => $metrics['delivered_amount'],
            'returned_amount' => $metrics['returned_amount'],
            'bonus_amount' => 0,
        ];
    }

    private function dailySummary(User $driver, EloquentCollection $ordersToday): array
    {
        $metrics = $this->metricsForOrders($ordersToday);

        return [
            'total_runsheets' => Runsheet::query()->where('driver_id', $driver->id)->count(),
            'open_runsheets' => Runsheet::query()->where('driver_id', $driver->id)->where('status', 'open')->count(),
            'closed_runsheets' => Runsheet::query()->where('driver_id', $driver->id)->where('status', 'closed')->count(),
            'total_orders' => $metrics['total_orders'],
            'today_orders' => $metrics['total_orders'],
            'active_orders' => $metrics['active_orders'],
            'pending_orders' => $metrics['pending_orders'],
            'delivered_orders' => $metrics['delivered_orders'],
            'remaining_orders' => $metrics['remaining_orders'],
            'failed_orders' => $metrics['failed_orders'],
            'success_rate' => $metrics['success_rate'],
            'progress_rate' => $metrics['progress_rate'],
            'distance_km' => 0,
            'display_depot' => (string) ($driver->depots->pluck('code')->filter()->first() ?: 'IZO-1'),
            'orders_total_amount' => $metrics['orders_total_amount'],
            'delivered_amount' => $metrics['delivered_amount'],
            'returned_amount' => $metrics['returned_amount'],
            'bonus_amount' => 0,
        ];
    }

    private function nextOrder(EloquentCollection $orders): ?array
    {
        $order = $orders
            ->filter(function (Order $item) {
                return !in_array((string) $item->order_status, array_merge($this->deliveredStatuses(), $this->returnedStatuses()), true);
            })
            ->sortBy('updated_at')
            ->first();

        if (!$order) {
            return null;
        }

        $query = trim(($order->address ?: '') . ' ' . ($order->city ?: ''));

        return [
            'id' => $order->id,
            'client_name' => $order->client_name ?: '-',
            'phone' => $order->phone ?: '',
            'city' => $order->city ?: '-',
            'address' => $order->address ?: '',
            'total' => (float) $order->total,
            'maps_url' => 'https://www.google.com/maps/search/?api=1&query=' . urlencode($query),
        ];
    }

    private function mapOrders(EloquentCollection $orders): array
    {
        if (!Schema::hasColumn('orders', 'latitude') || !Schema::hasColumn('orders', 'longitude')) {
            return [];
        }

        return $orders
            ->filter(fn (Order $order) => filled($order->latitude) && filled($order->longitude))
            ->values()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'client_name' => $order->client_name,
                'city' => $order->city,
                'status' => $order->order_status,
                'latitude' => (float) $order->latitude,
                'longitude' => (float) $order->longitude,
                'state' => $this->stateForStatus((string) $order->order_status),
            ])
            ->all();
    }

    private function cityPerformance(EloquentCollection $orders): array
    {
        return $orders
            ->groupBy(fn (Order $order) => (string) ($order->city ?: 'Non renseignee'))
            ->map(function ($groupedOrders, string $city) {
                $delivered = $groupedOrders->whereIn('order_status', $this->deliveredStatuses())->count();
                $returned = $groupedOrders->whereIn('order_status', $this->returnedStatuses())->count();
                $processed = $delivered + $returned;

                return [
                    'city' => $city,
                    'total' => $groupedOrders->count(),
                    'delivered' => $delivered,
                    'success_rate' => $processed > 0 ? round(($delivered / $processed) * 100) : 0,
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();
    }

    private function weeklyPerformance(User $driver): array
    {
        $days = collect(range(6, 0))->map(fn ($day) => now()->subDays($day));

        $labels = [];
        $delivered = [];
        $success = [];

        foreach ($days as $date) {
            $orders = Order::query()
                ->whereHas('runsheets', fn ($query) => $query->where('driver_id', $driver->id))
                ->whereDate('updated_at', $date->toDateString())
                ->get();

            $deliveredCount = $orders->whereIn('order_status', $this->deliveredStatuses())->count();
            $returnedCount = $orders->whereIn('order_status', $this->returnedStatuses())->count();
            $processed = $deliveredCount + $returnedCount;

            $labels[] = $date->locale('fr')->translatedFormat('D');
            $delivered[] = $deliveredCount;
            $success[] = $processed > 0 ? round(($deliveredCount / $processed) * 100) : 0;
        }

        return compact('labels', 'delivered', 'success');
    }

    private function hourlyDeliveries(User $driver): array
    {
        $rows = [];

        foreach (range(8, 22) as $hour) {
            $rows[] = [
                'hour' => sprintf('%02dh', $hour),
                'count' => Order::query()
                    ->whereHas('runsheets', fn ($query) => $query->where('driver_id', $driver->id))
                    ->whereIn('order_status', $this->deliveredStatuses())
                    ->whereDate('updated_at', today())
                    ->whereTime('updated_at', '>=', sprintf('%02d:00:00', $hour))
                    ->whereTime('updated_at', '<=', sprintf('%02d:59:59', $hour))
                    ->count(),
            ];
        }

        return $rows;
    }

    private function timelineFor(?Runsheet $runsheet): array
    {
        if (!$runsheet) {
            return [];
        }

        $runsheet->loadMissing(['orders.histories.actor:id,name']);

        $timeline = [];

        foreach ($runsheet->orders as $order) {
            foreach ($order->histories as $history) {
                $timeline[] = [
                    'time' => optional($history->created_at)->format('d/m H:i'),
                    'timestamp' => optional($history->created_at)->getTimestamp() ?? 0,
                    'title' => $history->title ?: $history->action,
                    'description' => $history->description,
                    'actor' => $history->actor?->name,
                    'status' => $order->order_status,
                    'client' => $order->client_name,
                    'color' => $this->colorForStatus((string) $order->order_status),
                ];
            }
        }

        return collect($timeline)
            ->sortByDesc('timestamp')
            ->map(function (array $item) {
                unset($item['timestamp']);

                return $item;
            })
            ->values()
            ->take(20)
            ->all();
    }

    private function dashboardTimeline(User $driver): array
    {
        $runsheet = $this->activeRunsheetFor($driver);

        if ($runsheet) {
            return $this->timelineFor($runsheet);
        }

        return [];
    }

    private function aggregateRunsheetStats(EloquentCollection $runsheets): array
    {
        $total = $runsheets->count();
        $delivered = (int) $runsheets->sum('delivered_orders_count');
        $returned = (int) $runsheets->sum('returned_orders_count');
        $remaining = (int) $runsheets->sum('remaining_orders_count');
        $processed = $delivered + $returned;

        return [
            'total_runsheets' => $total,
            'total_orders' => (int) $runsheets->sum('orders_count'),
            'delivered_orders' => $delivered,
            'failed_orders' => $returned,
            'returned_orders' => $returned,
            'remaining_orders' => $remaining,
            'open_runsheets' => (int) $runsheets->where('status', 'open')->count(),
            'success_rate' => $processed > 0 ? round(($delivered / $processed) * 100, 1) : 0,
        ];
    }

    private function depotOptionsFor(User $driver, EloquentCollection $runsheets): array
    {
        $labels = collect();

        foreach ($driver->depots as $depot) {
            $value = trim((string) ($depot->code ?: $depot->name));

            if ($value !== '') {
                $labels->push($value);
            }
        }

        foreach ($runsheets as $runsheet) {
            $value = trim((string) ($runsheet->display_depot ?? ''));

            if ($value !== '') {
                $labels->push($value);
            }
        }

        return $labels
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->map(fn (string $value) => ['value' => $value, 'label' => $value])
            ->all();
    }

    private function izoNetworkPosts()
    {
        return IzoNetworkPost::query()
            ->with('creator:id,name')
            ->active()
            ->orderByDesc('published_at')
            ->take(3)
            ->get();
    }

    private function deliveredStatuses(): array
    {
        return [
            IntegrationCatalogService::STATUS_DELIVERED,
            'Livree',
            'Livrée',
            'Livre',
            'Livré',
            'LivrÃ©e',
            'LivrÃ©',
            'LivrÃƒÂ©',
            'LivrÃƒÂ©e',
            'LivrÃƒÆ’Ã‚Â©',
            'LivrÃƒÆ’Ã‚Â©e',
        ];
    }

    private function returnedStatuses(): array
    {
        return [
            IntegrationCatalogService::STATUS_RETURN,
            IntegrationCatalogService::STATUS_RETURN_DEPOT,
            IntegrationCatalogService::STATUS_RETURN_FINAL,
            IntegrationCatalogService::STATUS_RETURN_RECEIVED,
            IntegrationCatalogService::STATUS_INTER_RETURN,
            'Retour',
            'Retour depot',
            'Retour final',
            'Retour recu',
            'RetournÃ©',
            'RetournÃƒÂ©',
            'RetournÃƒÆ’Ã‚Â©',
        ];
    }

    private function stateForStatus(string $status): string
    {
        $normalized = mb_strtolower($status);

        if (str_contains($normalized, 'livr')) {
            return 'delivered';
        }

        if (str_contains($normalized, 'retour')) {
            return 'returned';
        }

        if (str_contains($normalized, 'cours') || str_contains($normalized, 'livraison')) {
            return 'active';
        }

        return 'pending';
    }

    private function colorForStatus(string $status): string
    {
        return match ($this->stateForStatus($status)) {
            'delivered' => '#22c55e',
            'returned' => '#ef4444',
            'active' => '#5b3df5',
            default => '#f97316',
        };
    }

    private function routeOrders(EloquentCollection $orders): array
    {
        return $orders
            ->values()
            ->map(function (Order $order) {
                $state = $this->stateForStatus((string) $order->order_status);
                $mapsQuery = trim(collect([
                    $order->address,
                    $order->locality ?? null,
                    $order->city,
                    'Tunisie',
                ])->filter()->implode(', '));

                return [
                    'id' => $order->id,
                    'client_name' => $order->client_name,
                    'phone' => $order->phone,
                    'city' => $order->city,
                    'locality' => $order->locality ?? null,
                    'address' => $order->address,
                    'total' => (float) $order->total,
                    'status' => $order->order_status,
                    'label' => match ($state) {
                        'delivered' => 'Livre',
                        'returned' => 'Retour',
                        'active' => 'En cours',
                        default => 'En attente',
                    },
                    'state' => $state,
                    'latitude' => filled($order->latitude ?? null) ? (float) $order->latitude : null,
                    'longitude' => filled($order->longitude ?? null) ? (float) $order->longitude : null,
                    'search_address' => $mapsQuery,
                    'maps_url' => $mapsQuery !== ''
                        ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($mapsQuery)
                        : 'https://www.google.com/maps',
                ];
            })
            ->all();
    }

    private function metricsForOrders(EloquentCollection $orders): array
    {
        $deliveredStatuses = $this->deliveredStatuses();
        $returnedStatuses = $this->returnedStatuses();

        $deliveredOrders = $orders->filter(fn (Order $order) => in_array((string) $order->order_status, $deliveredStatuses, true));
        $returnedOrders = $orders->filter(fn (Order $order) => in_array((string) $order->order_status, $returnedStatuses, true));
        $activeOrders = $orders->filter(fn (Order $order) => $this->stateForStatus((string) $order->order_status) === 'active');
        $pendingOrders = $orders->filter(function (Order $order) use ($deliveredStatuses, $returnedStatuses) {
            $status = (string) $order->order_status;

            return !in_array($status, $deliveredStatuses, true)
                && !in_array($status, $returnedStatuses, true)
                && $this->stateForStatus($status) !== 'active';
        });

        $processed = $deliveredOrders->count() + $returnedOrders->count();

        return [
            'total_orders' => $orders->count(),
            'active_orders' => $activeOrders->count(),
            'pending_orders' => $pendingOrders->count(),
            'delivered_orders' => $deliveredOrders->count(),
            'failed_orders' => $returnedOrders->count(),
            'remaining_orders' => max($orders->count() - $processed, 0),
            'success_rate' => $processed > 0 ? round(($deliveredOrders->count() / $processed) * 100, 1) : 0,
            'progress_rate' => $orders->count() > 0 ? (int) round(($processed / $orders->count()) * 100) : 0,
            'orders_total_amount' => (float) $orders->sum('total'),
            'delivered_amount' => (float) $deliveredOrders->sum('total'),
            'returned_amount' => (float) $returnedOrders->sum('total'),
        ];
    }

    private function depotPositionFor(User $driver, ?Runsheet $runsheet): ?array
    {
        $depots = $driver->depots ?? new EloquentCollection();

        if ($depots->isEmpty()) {
            return null;
        }

        $displayDepot = trim((string) ($runsheet?->display_depot ?? ''));

        $depot = $depots->first(function ($item) use ($displayDepot) {
            $code = trim((string) ($item->code ?? ''));
            $name = trim((string) ($item->name ?? ''));
            $label = trim($code . ' - ' . $name);

            return $displayDepot !== '' && in_array($displayDepot, [$code, $name, $label], true);
        }) ?: $depots->first();

        return $this->parseCoordinates($depot?->location);
    }

    private function parseCoordinates(?string $location): ?array
    {
        $raw = trim((string) $location);

        if ($raw === '') {
            return null;
        }

        if (!preg_match('/(-?\d+(?:\.\d+)?)\s*[,;\/]\s*(-?\d+(?:\.\d+)?)/', $raw, $matches)) {
            return null;
        }

        $latitude = (float) $matches[1];
        $longitude = (float) $matches[2];

        if (abs($latitude) > 90 || abs($longitude) > 180) {
            return null;
        }

        return [
            'lat' => $latitude,
            'lng' => $longitude,
        ];
    }

    private function verificationStatus(): string
    {
        return "\u{00C0} vérifier";
    }
}
