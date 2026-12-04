<?php

namespace App\Http\Controllers\Admin\Integrations;

use App\Http\Controllers\Controller;
use App\Models\Depot;
use App\Models\Integration;
use App\Models\IntegrationOperation;
use App\Models\Order;
use App\Models\User;
use App\Services\Integrations\IntegrationCatalogService;
use App\Services\Settings\AppSettingsService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IntegrationPilotageController extends Controller
{
    private const BLOCKED_ORDER_STATUSES = [
        'En attente',
        'Au dépôt',
        'En livraison',
        'À vérifier',
        'Inter-retour',
    ];

    private const DRIVER_REQUIRED_STATUSES = [
        'En attente',
        'Au dépôt',
        'En livraison',
        'À vérifier',
    ];

    private const ERROR_INTEGRATION_STATUSES = [
        'error',
        'failed',
        'blocked',
        'sync_error',
        'api_error',
    ];

    public function __invoke(
        Request $request,
        IntegrationCatalogService $catalog,
        AppSettingsService $settings
    ): View|RedirectResponse|StreamedResponse {
        $filters = $this->filtersFromRequest($request);

        if ($filters['action'] === 'sync') {
            return redirect()
                ->route('admin.integrations.pilotage', $this->routeFilters($filters))
                ->with('success', 'Les indicateurs des intégrations ont été resynchronisés depuis les données disponibles.');
        }

        $returnStatuses = array_values(array_unique(array_merge(
            $catalog->returnStatuses(),
            ['Retourné']
        )));

        $integrations = Integration::query()
            ->with('depots:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'short_name', 'type', 'status', 'auth_username', 'auth_password', 'notes', 'logo_path']);

        $selectedIntegration = $filters['integration_id'] !== null
            ? $integrations->firstWhere('id', $filters['integration_id'])
            : null;

        $base = $this->ordersQuery($filters);

        if ($filters['action'] === 'export') {
            return $this->exportOrders($base, $selectedIntegration, $filters);
        }

        $operationsBase = $this->operationsQuery($filters);
        $comparisonIntegrations = $selectedIntegration ? collect([$selectedIntegration]) : $integrations;

        $totalOrders = (clone $base)->count();
        $deliveredOrders = (clone $base)->where('orders.order_status', IntegrationCatalogService::STATUS_DELIVERED)->count();
        $inDeliveryOrders = (clone $base)->where('orders.order_status', IntegrationCatalogService::STATUS_IN_DELIVERY)->count();
        $returnedOrders = (clone $base)->whereIn('orders.order_status', $returnStatuses)->count();
        $blockedOrdersCount = $this->blockedOrdersQuery(clone $base)->count();
        $partnerCollectedCount = $this->partnerCollectedQuery(clone $base)->count();
        $partnerCollectedAmount = (float) $this->partnerCollectedQuery(clone $base)->sum('orders.total');
        $partnerPendingCount = $this->partnerPendingQuery(clone $base)->count();
        $partnerPendingAmount = (float) $this->partnerPendingQuery(clone $base)->sum('orders.total');
        $deliveryRate = $totalOrders > 0 ? round(($deliveredOrders / $totalOrders) * 100, 1) : 0.0;

        $operationsSummary = [
            'total' => (clone $operationsBase)->count(),
            'open' => (clone $operationsBase)->where('status', 'open')->count(),
            'closed' => (clone $operationsBase)->where('status', 'closed')->count(),
            'send' => (clone $operationsBase)->where('type', 'send')->count(),
            'receive' => (clone $operationsBase)->where('type', 'receive')->count(),
            'payment' => (clone $operationsBase)->where('type', 'payment')->count(),
            'stalled' => $this->stalledOperationsQuery(clone $operationsBase)->count(),
        ];

        $errorOrdersCount = $this->errorOrdersQuery(clone $base)->count();
        $apiIssueCount = $errorOrdersCount + $comparisonIntegrations->where('status', 'inactive')->count() + $operationsSummary['stalled'];
        $apiErrorRate = $totalOrders > 0 ? round(($errorOrdersCount / $totalOrders) * 100, 1) : 0.0;
        $lastSyncAt = $this->resolveLatestSyncAt(clone $base, clone $operationsBase);

        $paymentBreakdown = [
            'Confirmé partenaire' => $partnerCollectedCount,
            'Livré à confirmer' => $partnerPendingCount,
            'Non éligible' => max($totalOrders - $partnerCollectedCount - $partnerPendingCount, 0),
        ];

        $deliveryBreakdown = [
            'Livré' => $deliveredOrders,
            'En livraison' => $inDeliveryOrders,
            'Bloqué' => $blockedOrdersCount,
            'Retours' => $returnedOrders,
        ];

        $cityBreakdown = $this->cityBreakdown(clone $base, $returnStatuses);
        $timelineSeries = $this->timelineSeries(clone $base);
        $comparisonRows = $this->comparisonRows(
            clone $base,
            clone $operationsBase,
            $comparisonIntegrations,
            $returnStatuses,
            $filters
        );

        $criticalOrders = $this->criticalOrders(clone $base, $returnStatuses);
        $activityFeed = $this->activityFeed(clone $base, clone $operationsBase, $returnStatuses);
        $alerts = $this->alerts(
            clone $base,
            clone $operationsBase,
            $comparisonIntegrations,
            $returnStatuses,
            $filters,
            $criticalOrders,
            $activityFeed
        );
        $detailPanel = $selectedIntegration
            ? $this->detailPanel($selectedIntegration, clone $base, clone $operationsBase, $returnStatuses, $filters)
            : null;

        $kpiCards = [
            [
                'label' => 'Total commandes intégrées',
                'value' => number_format($totalOrders, 0, ',', ' '),
                'meta' => $selectedIntegration ? 'Volume filtré pour cette intégration' : 'Vue consolidée de tous les partenaires',
                'icon' => 'ti ti-packages',
                'tone' => 'primary',
            ],
            [
                'label' => 'Commandes livrées',
                'value' => number_format($deliveredOrders, 0, ',', ' '),
                'meta' => $deliveryRate . '% du flux a abouti',
                'icon' => 'ti ti-truck-delivery',
                'tone' => 'success',
            ],
            [
                'label' => 'En livraison',
                'value' => number_format($inDeliveryOrders, 0, ',', ' '),
                'meta' => 'Commandes encore sur le terrain',
                'icon' => 'ti ti-route',
                'tone' => 'indigo',
            ],
            [
                'label' => 'Commandes bloquées',
                'value' => number_format($blockedOrdersCount, 0, ',', ' '),
                'meta' => 'Anomalies à traiter depuis plus de 48h',
                'icon' => 'ti ti-alert-triangle',
                'tone' => 'danger',
            ],
            [
                'label' => 'Retours',
                'value' => number_format($returnedOrders, 0, ',', ' '),
                'meta' => 'Retours et inter-retours en cours',
                'icon' => 'ti ti-arrow-back-up',
                'tone' => 'warning',
            ],
            [
                'label' => 'Taux de livraison',
                'value' => $deliveryRate . '%',
                'meta' => 'Performance globale de livraison',
                'icon' => 'ti ti-chart-donut-3',
                'tone' => 'success-soft',
            ],
            [
                'label' => 'Paiements collectés',
                'value' => $this->formatMoney($partnerCollectedAmount),
                'meta' => number_format($partnerCollectedCount, 0, ',', ' ') . ' commandes confirmées partenaire',
                'icon' => 'ti ti-wallet',
                'tone' => 'success',
            ],
            [
                'label' => 'Paiements en attente',
                'value' => $this->formatMoney($partnerPendingAmount),
                'meta' => number_format($partnerPendingCount, 0, ',', ' ') . ' commandes livrées à rapprocher',
                'icon' => 'ti ti-credit-card',
                'tone' => 'warning',
            ],
            [
                'label' => 'Dernière synchronisation',
                'value' => $lastSyncAt ? $lastSyncAt->format('d/m H:i') : 'Aucune',
                'meta' => $lastSyncAt ? $lastSyncAt->diffForHumans() : 'Pas encore de flux détecté',
                'icon' => 'ti ti-refresh',
                'tone' => 'neutral',
            ],
            [
                'label' => 'Taux erreur API',
                'value' => $apiErrorRate . '%',
                'meta' => number_format($apiIssueCount, 0, ',', ' ') . ' signaux API ou lots à vérifier',
                'icon' => 'ti ti-plug-connected-x',
                'tone' => 'danger-soft',
            ],
        ];

        return view('admin.integrations.pilotage', [
            'filters' => $filters,
            'title' => $selectedIntegration
                ? 'Dashboard intégration ' . $selectedIntegration->name
                : 'Tableau de bord des intégrations',
            'subtitle' => $selectedIntegration
                ? 'Vue détaillée de ' . $selectedIntegration->name . ' : commandes synchronisées, paiements partenaire, retours, alertes et performance commerciale.'
                : 'Vue globale des intégrations, commandes synchronisées, paiements, retours et performances.',
            'kpiCards' => $kpiCards,
            'alerts' => $alerts,
            'comparisonRows' => $comparisonRows,
            'detailPanel' => $detailPanel,
            'telemetryNote' => 'Les signaux API sont estimés à partir du statut actif du partenaire, des statuts d’intégration et des lots encore ouverts.',
            'operationsSummary' => $operationsSummary,
            'integrations' => $integrations,
            'selectedIntegration' => $selectedIntegration,
            'shippers' => User::query()->orderBy('name')->get(['id', 'name']),
            'cities' => Order::query()
                ->whereNotNull('integration_id')
                ->whereNotNull('city')
                ->distinct()
                ->orderBy('city')
                ->pluck('city'),
            'orderStatusOptions' => [
                'En attente',
                'Au dépôt',
                'En livraison',
                'Livré',
                'À vérifier',
                'Inter-retour',
                'Retour',
                'Retour dépôt',
                'Retour final',
                'Retour reçu',
            ],
            'paymentStatusOptions' => [
                'Payé',
                'Non payé',
                'En attente',
            ],
            'depots' => Depot::query()->orderBy('name')->get(),
            'settings' => $settings,
            'chartPayload' => [
                'timeline' => $timelineSeries,
                'cities' => $cityBreakdown,
                'comparison' => $comparisonRows->map(fn (array $row) => [
                    'integration' => $row['integration_name'],
                    'total' => $row['total_orders'],
                    'delivered' => $row['delivered_orders'],
                    'in_delivery' => $row['in_delivery_orders'] ?? 0,
                    'returned' => $row['returned_orders'],
                    'delivery_rate' => $row['delivery_rate'] ?? 0,
                    'api_error_rate' => $row['api_error_rate'] ?? 0,
                ])->values(),
                'delivery_breakdown' => $deliveryBreakdown,
                'payment_breakdown' => $paymentBreakdown,
                'meta' => [
                    'selected_integration' => $selectedIntegration?->name,
                    'total_orders' => $totalOrders,
                    'delivery_rate' => $deliveryRate,
                    'api_error_rate' => $apiErrorRate,
                ],
            ],
        ]);
    }

    private function filtersFromRequest(Request $request): array
    {
        return [
            'action' => trim((string) $request->string('action')),
            'integration_id' => $request->filled('integration_id') ? (int) $request->input('integration_id') : null,
            'shipper_id' => $request->filled('shipper_id') ? (int) $request->input('shipper_id') : null,
            'payment_status' => trim((string) $request->string('payment_status')),
            'order_status' => trim((string) $request->string('order_status')),
            'city' => trim((string) $request->string('city')),
            'date_from' => trim((string) $request->string('date_from')),
            'date_to' => trim((string) $request->string('date_to')),
        ];
    }

    private function routeFilters(array $filters, array $overrides = []): array
    {
        $payload = array_merge([
            'integration_id' => $filters['integration_id'],
            'shipper_id' => $filters['shipper_id'],
            'payment_status' => $filters['payment_status'],
            'order_status' => $filters['order_status'],
            'city' => $filters['city'],
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to'],
        ], $overrides);

        return array_filter($payload, static fn ($value) => $value !== null && $value !== '');
    }

    private function ordersQuery(array $filters): Builder
    {
        $query = Order::query()
            ->whereNotNull('orders.integration_id');

        $this->applyOrderFilters($query, $filters, true);

        return $query;
    }

    private function operationsQuery(array $filters): Builder
    {
        $query = IntegrationOperation::query()
            ->with('integration:id,name,short_name,status');

        if ($filters['integration_id'] !== null) {
            $query->where('integration_id', $filters['integration_id']);
        }

        if ($this->hasScopedOrderFilters($filters)) {
            $query->whereHas('orders', function (Builder $orders) use ($filters): void {
                $this->applyOrderFilters($orders, $filters, false);
            });
        }

        if ($filters['date_from'] !== '') {
            $query->whereDate('opened_at', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== '') {
            $query->whereDate('opened_at', '<=', $filters['date_to']);
        }

        return $query;
    }

    private function applyOrderFilters(Builder $query, array $filters, bool $includeDate): void
    {
        if ($filters['integration_id'] !== null) {
            $query->where('orders.integration_id', $filters['integration_id']);
        }

        if ($filters['shipper_id'] !== null) {
            $query->where('orders.shipper_id', $filters['shipper_id']);
        }

        if ($filters['payment_status'] !== '') {
            $query->where('orders.payment_status', $filters['payment_status']);
        }

        if ($filters['order_status'] !== '') {
            $query->where('orders.order_status', $filters['order_status']);
        }

        if ($filters['city'] !== '') {
            $query->where('orders.city', $filters['city']);
        }

        if ($includeDate && $filters['date_from'] !== '') {
            $query->whereDate('orders.created_at', '>=', $filters['date_from']);
        }

        if ($includeDate && $filters['date_to'] !== '') {
            $query->whereDate('orders.created_at', '<=', $filters['date_to']);
        }
    }

    private function hasScopedOrderFilters(array $filters): bool
    {
        return $filters['shipper_id'] !== null
            || $filters['payment_status'] !== ''
            || $filters['order_status'] !== ''
            || $filters['city'] !== '';
    }

    private function partnerCollectedQuery(Builder $query): Builder
    {
        return $query->where(function (Builder $partnerPaid): void {
            $partnerPaid
                ->whereNotNull('orders.integration_payment_confirmed_at')
                ->orWhereIn('orders.integration_status', ['payment_confirmed', 'paid']);
        });
    }

    private function partnerPendingQuery(Builder $query): Builder
    {
        return $query
            ->where('orders.order_status', IntegrationCatalogService::STATUS_DELIVERED)
            ->where(function (Builder $pending): void {
                $pending
                    ->whereNull('orders.integration_payment_confirmed_at')
                    ->where(function (Builder $status): void {
                        $status
                            ->whereNull('orders.integration_status')
                            ->orWhereNotIn('orders.integration_status', ['payment_confirmed', 'paid']);
                    });
            });
    }

    private function blockedOrdersQuery(Builder $query): Builder
    {
        return $query->where(function (Builder $blocked): void {
            $blocked
                ->whereIn('orders.integration_status', self::ERROR_INTEGRATION_STATUSES)
                ->orWhere(function (Builder $stale): void {
                    $stale
                        ->whereIn('orders.order_status', self::BLOCKED_ORDER_STATUSES)
                        ->where('orders.updated_at', '<=', now()->subHours(48));
                });
        });
    }

    private function errorOrdersQuery(Builder $query): Builder
    {
        return $query->whereIn('orders.integration_status', self::ERROR_INTEGRATION_STATUSES);
    }

    private function stalledOperationsQuery(Builder $query): Builder
    {
        return $query->where(function (Builder $stalled): void {
            $stalled
                ->where(function (Builder $openLots): void {
                    $openLots
                        ->where('status', 'open')
                        ->where('opened_at', '<=', now()->subHours(48));
                })
                ->orWhere('notes', 'like', '%erreur%')
                ->orWhere('notes', 'like', '%error%');
        });
    }

    private function resolveLatestSyncAt(Builder $base, Builder $operationsBase): ?Carbon
    {
        return $this->maxDate(
            (clone $base)->max('orders.integration_sent_at'),
            (clone $base)->max('orders.integration_received_at'),
            (clone $base)->max('orders.integration_payment_confirmed_at'),
            (clone $operationsBase)->max('opened_at'),
            (clone $operationsBase)->max('closed_at')
        );
    }

    private function maxDate(mixed ...$dates): ?Carbon
    {
        return collect($dates)
            ->filter()
            ->map(static fn ($date) => $date instanceof Carbon ? $date : Carbon::parse((string) $date))
            ->sortDesc()
            ->first();
    }

    private function cityBreakdown(Builder $base, array $returnStatuses): Collection
    {
        $placeholders = implode(', ', array_fill(0, count($returnStatuses), '?'));
        $bindings = array_merge(
            [IntegrationCatalogService::STATUS_DELIVERED, IntegrationCatalogService::STATUS_IN_DELIVERY],
            $returnStatuses
        );

        return (clone $base)
            ->selectRaw(
                "COALESCE(city, 'Sans ville') as city,
                COUNT(*) as total_orders,
                SUM(CASE WHEN order_status = ? THEN 1 ELSE 0 END) as delivered_orders,
                SUM(CASE WHEN order_status = ? THEN 1 ELSE 0 END) as in_delivery_orders,
                SUM(CASE WHEN order_status IN ({$placeholders}) THEN 1 ELSE 0 END) as returned_orders",
                $bindings
            )
            ->groupBy('city')
            ->orderByDesc('total_orders')
            ->limit(8)
            ->get()
            ->map(function ($row): array {
                $total = (int) $row->total_orders;
                $delivered = (int) $row->delivered_orders;

                return [
                    'city' => $row->city,
                    'total_orders' => $total,
                    'delivered_orders' => $delivered,
                    'in_delivery_orders' => (int) $row->in_delivery_orders,
                    'returned_orders' => (int) $row->returned_orders,
                    'delivery_rate' => $total > 0 ? round(($delivered / $total) * 100, 1) : 0.0,
                ];
            })
            ->values();
    }

    private function timelineSeries(Builder $base): Collection
    {
        $range = $this->timelineRange($base);
        $timelineBase = clone $base;

        if ($range['explicit'] === false) {
            $timelineBase->whereBetween('orders.created_at', [
                $range['start']->copy()->startOfDay(),
                $range['end']->copy()->endOfDay(),
            ]);
        }

        $timelineRows = $timelineBase
            ->selectRaw(
                "DATE(orders.created_at) as period,
                COUNT(*) as total_orders,
                SUM(CASE WHEN orders.order_status = ? THEN 1 ELSE 0 END) as delivered_orders,
                SUM(CASE WHEN orders.integration_payment_confirmed_at IS NOT NULL OR orders.integration_status IN ('payment_confirmed', 'paid') THEN 1 ELSE 0 END) as paid_orders",
                [IntegrationCatalogService::STATUS_DELIVERED]
            )
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->keyBy('period');

        return collect(CarbonPeriod::create($range['start'], $range['end']))
            ->map(function (Carbon $date) use ($timelineRows): array {
                $key = $date->format('Y-m-d');
                $row = $timelineRows->get($key);

                return [
                    'date' => $key,
                    'label' => $date->format('d/m'),
                    'total_orders' => (int) ($row->total_orders ?? 0),
                    'delivered_orders' => (int) ($row->delivered_orders ?? 0),
                    'paid_orders' => (int) ($row->paid_orders ?? 0),
                ];
            })
            ->values();
    }

    private function timelineRange(Builder $base): array
    {
        $dates = [
            'min' => (clone $base)->min('orders.created_at'),
            'max' => (clone $base)->max('orders.created_at'),
        ];

        $explicitStart = (string) request()->string('date_from');
        $explicitEnd = (string) request()->string('date_to');
        $hasExplicitRange = trim($explicitStart) !== '' || trim($explicitEnd) !== '';

        if ($hasExplicitRange) {
            $start = trim($explicitStart) !== '' ? Carbon::parse($explicitStart) : Carbon::parse($dates['min'] ?? now()->subDays(13));
            $end = trim($explicitEnd) !== '' ? Carbon::parse($explicitEnd) : Carbon::parse($dates['max'] ?? now());
        } else {
            $end = $dates['max'] ? Carbon::parse((string) $dates['max']) : now();
            $start = $end->copy()->subDays(13);
        }

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        if ($start->diffInDays($end) > 30) {
            $start = $end->copy()->subDays(30);
        }

        return [
            'start' => $start->startOfDay(),
            'end' => $end->startOfDay(),
            'explicit' => $hasExplicitRange,
        ];
    }

    private function comparisonRows(
        Builder $base,
        Builder $operationsBase,
        Collection $integrations,
        array $returnStatuses,
        array $filters
    ): Collection {
        $returnPlaceholders = implode(', ', array_fill(0, count($returnStatuses), '?'));
        $errorPlaceholders = implode(', ', array_fill(0, count(self::ERROR_INTEGRATION_STATUSES), '?'));

        $orderBindings = array_merge(
            [IntegrationCatalogService::STATUS_DELIVERED, IntegrationCatalogService::STATUS_IN_DELIVERY],
            $returnStatuses,
            self::ERROR_INTEGRATION_STATUSES
        );

        $orderSummary = (clone $base)
            ->selectRaw(
                "orders.integration_id,
                COUNT(*) as total_orders,
                SUM(CASE WHEN orders.order_status = ? THEN 1 ELSE 0 END) as delivered_orders,
                SUM(CASE WHEN orders.order_status = ? THEN 1 ELSE 0 END) as in_delivery_orders,
                SUM(CASE WHEN orders.order_status IN ({$returnPlaceholders}) THEN 1 ELSE 0 END) as returned_orders,
                SUM(CASE WHEN orders.integration_payment_confirmed_at IS NOT NULL OR orders.integration_status IN ('payment_confirmed', 'paid') THEN 1 ELSE 0 END) as partner_paid_orders,
                COALESCE(SUM(CASE WHEN orders.integration_payment_confirmed_at IS NOT NULL OR orders.integration_status IN ('payment_confirmed', 'paid') THEN orders.total ELSE 0 END), 0) as partner_paid_amount,
                SUM(CASE WHEN orders.integration_status IN ({$errorPlaceholders}) THEN 1 ELSE 0 END) as error_orders,
                MAX(orders.integration_sent_at) as last_sent_at,
                MAX(orders.integration_received_at) as last_received_at,
                MAX(orders.integration_payment_confirmed_at) as last_payment_confirmed_at",
                $orderBindings
            )
            ->groupBy('orders.integration_id')
            ->get()
            ->keyBy('integration_id');

        $operationSummary = (clone $operationsBase)
            ->selectRaw(
                "integration_id,
                SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open_lots,
                SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed_lots,
                SUM(CASE WHEN status = 'open' AND opened_at <= ? THEN 1 ELSE 0 END) as stalled_lots,
                MAX(opened_at) as last_opened_at,
                MAX(closed_at) as last_closed_at",
                [now()->subHours(48)]
            )
            ->groupBy('integration_id')
            ->get()
            ->keyBy('integration_id');

        return $integrations
            ->map(function (Integration $integration) use ($orderSummary, $operationSummary, $filters): array {
                $orders = $orderSummary->get($integration->id);
                $operations = $operationSummary->get($integration->id);

                $total = (int) ($orders->total_orders ?? 0);
                $delivered = (int) ($orders->delivered_orders ?? 0);
                $inDelivery = (int) ($orders->in_delivery_orders ?? 0);
                $returned = (int) ($orders->returned_orders ?? 0);
                $errorOrders = (int) ($orders->error_orders ?? 0);
                $deliveryRate = $total > 0 ? round(($delivered / $total) * 100, 1) : 0.0;
                $errorRate = $total > 0 ? round(($errorOrders / $total) * 100, 1) : 0.0;
                $lastSyncAt = $this->maxDate(
                    $orders->last_sent_at ?? null,
                    $orders->last_received_at ?? null,
                    $orders->last_payment_confirmed_at ?? null,
                    $operations->last_closed_at ?? null,
                    $operations->last_opened_at ?? null
                );

                return [
                    'integration_id' => $integration->id,
                    'integration_name' => $integration->name,
                    'short_name' => $integration->short_name,
                    'status' => $integration->status,
                    'status_label' => $integration->status === 'active' ? 'API active' : 'API inactive',
                    'status_tone' => $integration->status === 'active' ? 'success' : 'danger',
                    'total_orders' => $total,
                    'delivered_orders' => $delivered,
                    'in_delivery_orders' => $inDelivery,
                    'returned_orders' => $returned,
                    'partner_paid_orders' => (int) ($orders->partner_paid_orders ?? 0),
                    'partner_paid_amount' => (float) ($orders->partner_paid_amount ?? 0),
                    'open_lots' => (int) ($operations->open_lots ?? 0),
                    'closed_lots' => (int) ($operations->closed_lots ?? 0),
                    'stalled_lots' => (int) ($operations->stalled_lots ?? 0),
                    'delivery_rate' => $deliveryRate,
                    'error_rate' => $errorRate,
                    'last_sync_at' => $lastSyncAt,
                    'last_sync_label' => $lastSyncAt ? $lastSyncAt->format('d/m/Y H:i') : 'Aucune synchronisation',
                    'view_url' => route('admin.integrations.pilotage', $this->routeFilters($filters, [
                        'integration_id' => $integration->id,
                    ])),
                ];
            })
            ->sortByDesc('total_orders')
            ->values();
    }

    private function shipperPerformance(Builder $base, array $returnStatuses, int $limit): Collection
    {
        $returnPlaceholders = implode(', ', array_fill(0, count($returnStatuses), '?'));
        $bindings = array_merge(
            [IntegrationCatalogService::STATUS_DELIVERED],
            $returnStatuses
        );

        return (clone $base)
            ->join('users', 'orders.shipper_id', '=', 'users.id')
            ->selectRaw(
                "users.id as shipper_id,
                users.name as shipper_name,
                COUNT(*) as total_orders,
                COALESCE(SUM(orders.total), 0) as gross_amount,
                SUM(CASE WHEN orders.order_status = ? THEN 1 ELSE 0 END) as delivered_orders,
                SUM(CASE WHEN orders.order_status IN ({$returnPlaceholders}) THEN 1 ELSE 0 END) as returned_orders,
                SUM(CASE WHEN orders.integration_payment_confirmed_at IS NOT NULL OR orders.integration_status IN ('payment_confirmed', 'paid') THEN 1 ELSE 0 END) as partner_paid_orders",
                $bindings
            )
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total_orders')
            ->limit($limit)
            ->get()
            ->map(function ($row): array {
                $total = (int) $row->total_orders;
                $delivered = (int) $row->delivered_orders;

                return [
                    'shipper_id' => (int) $row->shipper_id,
                    'shipper_name' => $row->shipper_name,
                    'total_orders' => $total,
                    'gross_amount' => (float) $row->gross_amount,
                    'delivered_orders' => $delivered,
                    'returned_orders' => (int) $row->returned_orders,
                    'partner_paid_orders' => (int) $row->partner_paid_orders,
                    'delivery_rate' => $total > 0 ? round(($delivered / $total) * 100, 1) : 0.0,
                ];
            })
            ->values();
    }

    private function recentOperations(Builder $operationsBase): Collection
    {
        return (clone $operationsBase)
            ->withCount('orders')
            ->latest('opened_at')
            ->take(8)
            ->get()
            ->map(function (IntegrationOperation $operation): array {
                return [
                    'id' => $operation->id,
                    'type' => $operation->type,
                    'type_label' => $operation->typeLabel(),
                    'status' => $operation->status,
                    'status_label' => $operation->status === 'open' ? 'Ouvert' : 'Clôturé',
                    'status_tone' => $operation->status === 'open' ? 'warning' : 'success',
                    'integration_name' => $operation->integration?->name ?? 'Intégration',
                    'orders_count' => (int) $operation->orders_count,
                    'opened_at_label' => optional($operation->opened_at)->format('d/m/Y H:i') ?: '-',
                    'link' => $operation->integration
                        ? route('admin.integrations.operations.show', [$operation->integration, $operation->type, $operation])
                        : null,
                ];
            })
            ->values();
    }

    private function alerts(
        Builder $base,
        Builder $operationsBase,
        Collection $integrations,
        array $returnStatuses,
        array $filters,
        Collection $criticalOrders,
        Collection $activityFeed
    ): Collection {
        $withoutDriverCount = (clone $base)
            ->whereIn('orders.order_status', self::DRIVER_REQUIRED_STATUSES)
            ->whereDoesntHave('runsheets', fn (Builder $runsheets) => $runsheets->where('status', 'open'))
            ->count();

        $blockedCount = $this->blockedOrdersQuery(clone $base)->count();
        $failedLotsCount = $this->stalledOperationsQuery(clone $operationsBase)->count();

        $inconsistentPaymentsCount = (clone $base)
            ->where('orders.order_status', IntegrationCatalogService::STATUS_DELIVERED)
            ->where('orders.payment_status', IntegrationCatalogService::PAYMENT_PAID)
            ->whereNull('orders.integration_payment_confirmed_at')
            ->where('orders.updated_at', '<=', now()->subHours(72))
            ->count();

        $returnPendingStatuses = array_values(array_diff($returnStatuses, [IntegrationCatalogService::STATUS_RETURN_RECEIVED]));
        $unprocessedReturnsCount = (clone $base)
            ->whereIn('orders.order_status', $returnPendingStatuses)
            ->where('orders.updated_at', '<=', now()->subHours(48))
            ->count();

        $apiIssueCount = $this->errorOrdersQuery(clone $base)->count()
            + $integrations->where('status', 'inactive')->count()
            + $failedLotsCount;

        $withoutDriverItems = $criticalOrders
            ->where('reason', 'Sans livreur assigné')
            ->take(8)
            ->map(fn (array $row) => [
                'title' => 'Commande #' . $row['id'] . ' · ' . $row['client_name'],
                'meta' => $row['city'] . ' · ' . $row['shipper_name'],
                'extra' => $row['blocked_for'] . ' · ' . $row['order_status'],
                'link' => $row['action_url'],
            ])
            ->values();

        $blockedItems = $criticalOrders
            ->where('reason', 'Commande bloquée depuis plus de 48h')
            ->take(8)
            ->map(fn (array $row) => [
                'title' => 'Commande #' . $row['id'] . ' · ' . $row['client_name'],
                'meta' => $row['integration_name'] . ' · ' . $row['city'],
                'extra' => $row['blocked_for'] . ' · ' . $row['order_status'],
                'link' => $row['action_url'],
            ])
            ->values();

        $failedLotItems = $this->stalledOperationsQuery(clone $operationsBase)
            ->latest('opened_at')
            ->take(8)
            ->get()
            ->map(fn (IntegrationOperation $operation) => [
                'title' => 'Lot #' . $operation->id . ' · ' . $operation->typeLabel(),
                'meta' => ($operation->integration?->name ?? 'Intégration') . ' · ' . ((int) $operation->orders_count) . ' commande(s)',
                'extra' => optional($operation->opened_at)->format('d/m/Y H:i') ?: '-',
                'link' => $operation->integration
                    ? route('admin.integrations.operations.show', [$operation->integration, $operation->type, $operation])
                    : null,
            ])
            ->values();

        $paymentItems = $criticalOrders
            ->where('reason', 'Paiement à rapprocher')
            ->take(8)
            ->map(fn (array $row) => [
                'title' => 'Commande #' . $row['id'] . ' · ' . $row['client_name'],
                'meta' => $row['integration_name'] . ' · ' . $row['payment_status'],
                'extra' => $row['blocked_for'],
                'link' => $row['action_url'],
            ])
            ->values();

        $returnItems = $criticalOrders
            ->where('reason', 'Retour non traité')
            ->take(8)
            ->map(fn (array $row) => [
                'title' => 'Commande #' . $row['id'] . ' · ' . $row['client_name'],
                'meta' => $row['integration_name'] . ' · ' . $row['city'],
                'extra' => $row['blocked_for'] . ' · ' . $row['order_status'],
                'link' => $row['action_url'],
            ])
            ->values();

        $apiItems = collect($integrations
            ->where('status', 'inactive')
            ->take(4)
            ->map(fn (Integration $integration) => [
                'title' => $integration->name,
                'meta' => 'API inactive',
                'extra' => 'Configuration à vérifier',
                'link' => route('admin.integrations.pilotage', $this->routeFilters($filters, [
                    'integration_id' => $integration->id,
                ])),
            ])
            ->all())
            ->merge(
                $activityFeed
                    ->whereIn('type', ['erreur API', 'lot échoué'])
                    ->take(8)
                    ->map(fn (array $item) => [
                        'title' => $item['title'],
                        'meta' => $item['meta'],
                        'extra' => $item['timestamp_label'],
                        'link' => $item['link'],
                    ])
            )
            ->unique('title')
            ->values();

        return collect([
            [
                'title' => 'Commandes sans livreur',
                'icon' => 'ti ti-user-x',
                'priority' => 'Haute',
                'priority_tone' => 'danger',
                'count' => $withoutDriverCount,
                'description' => 'Commandes intégrées en attente ou en livraison sans runsheet ouverte.',
                'modal_id' => 'alert-without-driver',
                'items' => $withoutDriverItems,
                'empty_message' => 'Aucune commande sans livreur sur le filtre actuel.',
            ],
            [
                'title' => 'Commandes bloquées +48h',
                'icon' => 'ti ti-alert-octagon',
                'priority' => 'Haute',
                'priority_tone' => 'danger',
                'count' => $blockedCount,
                'description' => 'Commandes bloquées sur le flux intégration ou restées sans progression depuis 48h.',
                'modal_id' => 'alert-blocked-orders',
                'items' => $blockedItems,
                'empty_message' => 'Aucune commande bloquée +48h sur le filtre actuel.',
            ],
            [
                'title' => 'Lots d’intégration échoués',
                'icon' => 'ti ti-package-off',
                'priority' => 'Moyenne',
                'priority_tone' => 'warning',
                'count' => $failedLotsCount,
                'description' => 'Lots ouverts trop longtemps ou signalés avec un commentaire d’erreur.',
                'modal_id' => 'alert-failed-lots',
                'items' => $failedLotItems,
                'empty_message' => 'Aucun lot en anomalie sur la période courante.',
            ],
            [
                'title' => 'Paiements incohérents',
                'icon' => 'ti ti-receipt-2',
                'priority' => 'Moyenne',
                'priority_tone' => 'warning',
                'count' => $inconsistentPaymentsCount,
                'description' => 'Commandes client marquées payées mais non confirmées côté partenaire.',
                'modal_id' => 'alert-payment-gap',
                'items' => $paymentItems,
                'empty_message' => 'Aucun écart paiement détecté sur le filtre actuel.',
            ],
            [
                'title' => 'Retours non traités',
                'icon' => 'ti ti-arrow-back-up',
                'priority' => 'Moyenne',
                'priority_tone' => 'warning',
                'count' => $unprocessedReturnsCount,
                'description' => 'Retours présents dans le flux partenaire sans traitement final.',
                'modal_id' => 'alert-pending-returns',
                'items' => $returnItems,
                'empty_message' => 'Aucun retour non traité sur le filtre actuel.',
            ],
            [
                'title' => 'API inactive ou erreur de synchronisation',
                'icon' => 'ti ti-plug-connected-x',
                'priority' => 'Haute',
                'priority_tone' => 'danger',
                'count' => $apiIssueCount,
                'description' => 'Combinaison des statuts API inactifs, erreurs d’intégration et lots bloqués.',
                'modal_id' => 'alert-api-issues',
                'items' => $apiItems,
                'empty_message' => 'Aucun incident API ou synchronisation sur le filtre actuel.',
            ],
        ])->values();
    }

    private function criticalOrders(Builder $base, array $returnStatuses): Collection
    {
        $returnPendingStatuses = array_values(array_diff($returnStatuses, [IntegrationCatalogService::STATUS_RETURN_RECEIVED]));

        return (clone $base)
            ->with([
                'integration:id,name,short_name',
                'shipper:id,name',
            ])
            ->withCount([
                'runsheets as open_runsheets_count' => fn (Builder $runsheets) => $runsheets->where('status', 'open'),
            ])
            ->where(function (Builder $query) use ($returnPendingStatuses): void {
                $query
                    ->where(function (Builder $withoutDriver): void {
                        $withoutDriver
                            ->whereIn('orders.order_status', self::DRIVER_REQUIRED_STATUSES)
                            ->whereDoesntHave('runsheets', fn (Builder $runsheets) => $runsheets->where('status', 'open'));
                    })
                    ->orWhere(function (Builder $blocked): void {
                        $blocked
                            ->whereIn('orders.order_status', self::BLOCKED_ORDER_STATUSES)
                            ->where('orders.updated_at', '<=', now()->subHours(48));
                    })
                    ->orWhere(function (Builder $returns) use ($returnPendingStatuses): void {
                        $returns
                            ->whereIn('orders.order_status', $returnPendingStatuses)
                            ->where('orders.updated_at', '<=', now()->subHours(48));
                    })
                    ->orWhere(function (Builder $payments): void {
                        $payments
                            ->where('orders.order_status', IntegrationCatalogService::STATUS_DELIVERED)
                            ->where('orders.payment_status', IntegrationCatalogService::PAYMENT_PAID)
                            ->whereNull('orders.integration_payment_confirmed_at')
                            ->where('orders.updated_at', '<=', now()->subHours(72));
                    })
                    ->orWhereIn('orders.integration_status', self::ERROR_INTEGRATION_STATUSES);
            })
            ->latest('orders.updated_at')
            ->take(12)
            ->get()
            ->map(function (Order $order) use ($returnPendingStatuses): array {
                [$reason, $severity] = $this->criticalReason($order, $returnPendingStatuses);
                $stalledSince = $order->updated_at ?? $order->created_at;

                return [
                    'id' => $order->id,
                    'client_name' => $order->client_name,
                    'phone' => $order->phone,
                    'city' => $order->city ?: '-',
                    'shipper_name' => $order->shipper?->name ?? '-',
                    'integration_name' => $order->integration?->name ?? ($order->integration_name ?: '-'),
                    'order_status' => $order->order_status ?: '-',
                    'payment_status' => $order->payment_status ?: '-',
                    'reason' => $reason,
                    'severity' => $severity,
                    'blocked_for' => $this->humanDuration($stalledSince),
                    'action_url' => route('admin.orders.index', ['search' => $order->id]),
                ];
            })
            ->values();
    }

    private function criticalReason(Order $order, array $returnPendingStatuses): array
    {
        if (in_array((string) $order->integration_status, self::ERROR_INTEGRATION_STATUSES, true)) {
            return ['Erreur API / synchronisation', 'danger'];
        }

        if ((int) ($order->open_runsheets_count ?? 0) < 1
            && in_array((string) $order->order_status, self::DRIVER_REQUIRED_STATUSES, true)) {
            return ['Sans livreur assigné', 'danger'];
        }

        if ((string) $order->order_status === IntegrationCatalogService::STATUS_DELIVERED
            && (string) $order->payment_status === IntegrationCatalogService::PAYMENT_PAID
            && $order->integration_payment_confirmed_at === null) {
            return ['Paiement à rapprocher', 'warning'];
        }

        if (in_array((string) $order->order_status, $returnPendingStatuses, true)) {
            return ['Retour non traité', 'warning'];
        }

        return ['Commande bloquée depuis plus de 48h', 'danger'];
    }

    private function activityFeed(Builder $base, Builder $operationsBase, array $returnStatuses): Collection
    {
        $feed = collect();

        $feed = $feed->merge(
            (clone $base)
                ->with(['integration:id,name', 'shipper:id,name'])
                ->whereNotNull('orders.integration_sent_at')
                ->latest('orders.integration_sent_at')
                ->take(4)
                ->get()
                ->map(fn (Order $order) => [
                    'key' => 'sync-order-' . $order->id,
                    'type' => 'commande synchronisée',
                    'tone' => 'primary',
                    'title' => 'Commande #' . $order->id . ' synchronisée vers ' . ($order->integration?->name ?? 'le partenaire'),
                    'meta' => trim(($order->client_name ?: 'Client') . ' · ' . ($order->city ?: 'Sans ville')),
                    'timestamp' => $order->integration_sent_at,
                    'timestamp_label' => optional($order->integration_sent_at)->format('d/m/Y H:i'),
                    'link' => route('admin.orders.index', ['search' => $order->id]),
                ])
        );

        $feed = $feed->merge(
            (clone $base)
                ->with(['integration:id,name'])
                ->whereNotNull('orders.integration_payment_confirmed_at')
                ->latest('orders.integration_payment_confirmed_at')
                ->take(4)
                ->get()
                ->map(fn (Order $order) => [
                    'key' => 'payment-order-' . $order->id,
                    'type' => 'paiement validé',
                    'tone' => 'success',
                    'title' => 'Paiement partenaire validé pour la commande #' . $order->id,
                    'meta' => ($order->integration?->name ?? 'Partenaire') . ' · ' . $this->formatMoney((float) $order->total),
                    'timestamp' => $order->integration_payment_confirmed_at,
                    'timestamp_label' => optional($order->integration_payment_confirmed_at)->format('d/m/Y H:i'),
                    'link' => route('admin.orders.index', ['search' => $order->id]),
                ])
        );

        $feed = $feed->merge(
            (clone $base)
                ->with(['integration:id,name'])
                ->whereNotNull('orders.integration_received_at')
                ->whereIn('orders.order_status', $returnStatuses)
                ->latest('orders.integration_received_at')
                ->take(4)
                ->get()
                ->map(fn (Order $order) => [
                    'key' => 'return-order-' . $order->id,
                    'type' => 'retour créé',
                    'tone' => 'warning',
                    'title' => 'Retour enregistré pour la commande #' . $order->id,
                    'meta' => ($order->integration?->name ?? 'Partenaire') . ' · ' . ($order->city ?: 'Sans ville'),
                    'timestamp' => $order->integration_received_at,
                    'timestamp_label' => optional($order->integration_received_at)->format('d/m/Y H:i'),
                    'link' => route('admin.orders.index', ['search' => $order->id]),
                ])
        );

        $feed = $feed->merge(
            $this->stalledOperationsQuery(clone $operationsBase)
                ->latest('opened_at')
                ->take(4)
                ->get()
                ->map(fn (IntegrationOperation $operation) => [
                    'key' => 'failed-lot-' . $operation->id,
                    'type' => 'lot échoué',
                    'tone' => 'danger',
                    'title' => 'Lot #' . $operation->id . ' à vérifier sur ' . ($operation->integration?->name ?? 'une intégration'),
                    'meta' => $operation->typeLabel() . ' · ' . ((int) $operation->orders_count) . ' commande(s)',
                    'timestamp' => $operation->opened_at ?? $operation->created_at,
                    'timestamp_label' => optional($operation->opened_at ?? $operation->created_at)->format('d/m/Y H:i'),
                    'link' => $operation->integration
                        ? route('admin.integrations.operations.show', [$operation->integration, $operation->type, $operation])
                        : null,
                ])
        );

        $feed = $feed->merge(
            (clone $operationsBase)
                ->where('status', 'closed')
                ->latest('closed_at')
                ->take(4)
                ->get()
                ->map(fn (IntegrationOperation $operation) => [
                    'key' => 'closed-lot-' . $operation->id,
                    'type' => 'lot clôturé',
                    'tone' => 'success',
                    'title' => 'Lot #' . $operation->id . ' clôturé',
                    'meta' => ($operation->integration?->name ?? 'Partenaire') . ' · ' . $operation->typeLabel(),
                    'timestamp' => $operation->closed_at ?? $operation->updated_at,
                    'timestamp_label' => optional($operation->closed_at ?? $operation->updated_at)->format('d/m/Y H:i'),
                    'link' => $operation->integration
                        ? route('admin.integrations.operations.show', [$operation->integration, $operation->type, $operation])
                        : null,
                ])
        );

        $feed = $feed->merge(
            $this->errorOrdersQuery(clone $base)
                ->with(['integration:id,name'])
                ->latest('orders.updated_at')
                ->take(4)
                ->get()
                ->map(fn (Order $order) => [
                    'key' => 'api-error-order-' . $order->id,
                    'type' => 'erreur API',
                    'tone' => 'danger',
                    'title' => 'Erreur de synchronisation sur la commande #' . $order->id,
                    'meta' => ($order->integration?->name ?? 'Partenaire') . ' · statut ' . ($order->integration_status ?: '-'),
                    'timestamp' => $order->updated_at,
                    'timestamp_label' => optional($order->updated_at)->format('d/m/Y H:i'),
                    'link' => route('admin.orders.index', ['search' => $order->id]),
                ])
        );

        $feed = $feed->merge(
            $this->blockedOrdersQuery(clone $base)
                ->with(['integration:id,name'])
                ->latest('orders.updated_at')
                ->take(4)
                ->get()
                ->map(fn (Order $order) => [
                    'key' => 'blocked-order-' . $order->id,
                    'type' => 'commande bloquée',
                    'tone' => 'warning',
                    'title' => 'Commande #' . $order->id . ' bloquée',
                    'meta' => ($order->integration?->name ?? 'Partenaire') . ' · ' . ($order->order_status ?: '-'),
                    'timestamp' => $order->updated_at,
                    'timestamp_label' => optional($order->updated_at)->format('d/m/Y H:i'),
                    'link' => route('admin.orders.index', ['search' => $order->id]),
                ])
        );

        return $feed
            ->filter(fn (array $item) => $item['timestamp'] !== null)
            ->sortByDesc('timestamp')
            ->unique('key')
            ->take(12)
            ->values();
    }

    private function detailPanel(
        Integration $integration,
        Builder $base,
        Builder $operationsBase,
        array $returnStatuses,
        array $filters
    ): array {
        $latestLots = collect(IntegrationOperation::TYPES)
            ->mapWithKeys(function (string $type) use ($operationsBase): array {
                return [
                    $type => (clone $operationsBase)
                        ->where('type', $type)
                        ->latest('opened_at')
                        ->take(3)
                        ->get()
                        ->map(function (IntegrationOperation $operation): array {
                            return [
                                'id' => $operation->id,
                                'status' => $operation->status,
                                'status_label' => $operation->status === 'open' ? 'Ouvert' : 'Clôturé',
                                'status_tone' => $operation->status === 'open' ? 'warning' : 'success',
                                'orders_count' => (int) $operation->orders_count,
                                'opened_at_label' => optional($operation->opened_at)->format('d/m/Y H:i') ?: '-',
                                'link' => $operation->integration
                                    ? route('admin.integrations.operations.show', [$operation->integration, $operation->type, $operation])
                                    : null,
                            ];
                        })
                        ->values(),
                ];
            });

        $recentOrders = (clone $base)
            ->with(['shipper:id,name'])
            ->latest('orders.updated_at')
            ->take(8)
            ->get()
            ->map(function (Order $order): array {
                return [
                    'id' => $order->id,
                    'client_name' => $order->client_name,
                    'city' => $order->city ?: '-',
                    'shipper_name' => $order->shipper?->name ?? '-',
                    'order_status' => $order->order_status ?: '-',
                    'payment_status' => $order->payment_status ?: '-',
                    'amount' => $this->formatMoney((float) $order->total),
                    'link' => route('admin.orders.index', ['search' => $order->id]),
                ];
            })
            ->values();

        $recentApiErrors = $this->errorOrdersQuery(clone $base)
            ->latest('orders.updated_at')
            ->take(4)
            ->get()
            ->map(function (Order $order): array {
                return [
                    'label' => 'Commande #' . $order->id . ' · ' . ($order->integration_status ?: 'erreur'),
                    'meta' => optional($order->updated_at)->format('d/m/Y H:i') ?: '-',
                ];
            });

        if ($recentApiErrors->isEmpty() && $integration->status === 'inactive') {
            $recentApiErrors = collect([
                [
                    'label' => 'API inactive pour ' . $integration->name,
                    'meta' => 'Le partenaire est actuellement désactivé dans la configuration.',
                ],
            ]);
        }

        return [
            'name' => $integration->name,
            'short_name' => $integration->short_name,
            'type' => $integration->type,
            'status' => $integration->status,
            'status_label' => $integration->status === 'active' ? 'Connexion active' : 'Connexion inactive',
            'status_tone' => $integration->status === 'active' ? 'success' : 'danger',
            'depots' => $integration->depots->pluck('name')->values(),
            'auth_username_masked' => $this->maskCredential($integration->auth_username),
            'auth_password_masked' => $this->maskPassword($this->resolveIntegrationPasswordForDisplay($integration)),
            'notes' => trim((string) $integration->notes),
            'latest_lots' => $latestLots,
            'recent_orders' => $recentOrders,
            'recent_api_errors' => $recentApiErrors->values(),
            'shipper_performance' => $this->shipperPerformance(clone $base, $returnStatuses, 6),
            'settings_url' => route('admin.integrations.edit', $integration),
            'focus_url' => route('admin.integrations.pilotage', $this->routeFilters($filters, [
                'integration_id' => $integration->id,
            ])),
        ];
    }

    private function exportOrders(Builder $base, ?Integration $selectedIntegration, array $filters): StreamedResponse
    {
        $fileName = 'integrations-dashboard-'
            . ($selectedIntegration ? Str::slug($selectedIntegration->name) . '-' : '')
            . now()->format('Ymd-His')
            . '.csv';

        $query = (clone $base)
            ->with(['integration:id,name', 'shipper:id,name'])
            ->orderBy('orders.id');

        return response()->streamDownload(function () use ($query, $filters): void {
            $handle = fopen('php://output', 'wb');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Commande',
                'Client',
                'Telephone',
                'Ville',
                'Expediteur',
                'Integration',
                'Statut livraison',
                'Statut paiement',
                'Statut integration',
                'Total',
                'Creee le',
            ], ';');

            $query->chunk(200, function ($orders) use ($handle): void {
                foreach ($orders as $order) {
                    fputcsv($handle, [
                        $order->id,
                        $order->client_name,
                        $order->phone,
                        $order->city,
                        $order->shipper?->name,
                        $order->integration?->name ?? $order->integration_name,
                        $order->order_status,
                        $order->payment_status,
                        $order->integration_status,
                        number_format((float) $order->total, 2, '.', ''),
                        optional($order->created_at)->format('Y-m-d H:i:s'),
                    ], ';');
                }
            });

            if ($filters['date_from'] !== '' || $filters['date_to'] !== '') {
                fputcsv($handle, [], ';');
                fputcsv($handle, ['Periode', trim(($filters['date_from'] ?: '...') . ' -> ' . ($filters['date_to'] ?: '...'))], ';');
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function formatMoney(float $value): string
    {
        return number_format($value, 2, ',', ' ') . ' DT';
    }

    private function humanDuration(?Carbon $since): string
    {
        if (!$since) {
            return '-';
        }

        $hours = max(1, $since->diffInHours(now()));

        if ($hours < 24) {
            return $hours . 'h';
        }

        $days = intdiv($hours, 24);
        $remainingHours = $hours % 24;

        return $days . 'j ' . $remainingHours . 'h';
    }

    private function maskCredential(?string $value): string
    {
        $clean = trim((string) $value);

        if ($clean === '') {
            return 'Non renseigné';
        }

        return Str::mask($clean, '•', 3);
    }

    private function maskPassword(?string $value): string
    {
        $clean = trim((string) $value);

        if ($clean === '') {
            return 'Non renseigné';
        }

        return str_repeat('•', max(Str::length($clean), 8));
    }
    private function resolveIntegrationPasswordForDisplay(Integration $integration): ?string
    {
        $raw = trim((string) $integration->getRawOriginal('auth_password'));

        if ($raw === '') {
            return null;
        }

        try {
            $decrypted = trim((string) Crypt::decryptString($raw));

            return $decrypted !== '' ? $decrypted : null;
        } catch (\Throwable) {
            return $raw;
        }
    }
}
