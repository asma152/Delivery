<?php

namespace App\Services\Drivers;

use App\Models\Depot;
use App\Models\Order;
use App\Models\PaymentOperation;
use App\Models\ReturnOperation;
use App\Models\User;
use App\Support\Roles\RoleCatalog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ShipperService
{
    public const CIN_LENGTH = 8;
    public const VAT_LENGTH = 7;
    public const RIB_LENGTH = 20;

    public function roleValues(): array
    {
        return RoleCatalog::shipperPortalValues();
    }

    public function createPageData(): array
    {
        $shipper = new User();
        $shipper->role = 'expediteur';
        $shipper->status = 'active';
        $shipper->tax_rate = 0;
        $shipper->delivered_rate = 0;
        $shipper->returned_rate = 0;
        $shipper->shipper_extra_fee = 0;
        $shipper->shipper_payment_type = 'virement';
        $shipper->shipper_payment_frequency = 'weekly';
        $shipper->governorate_delivery_rates = [];
        $shipper->governorate_return_rates = [];
        $shipper->setRelation('depots', new EloquentCollection());

        return $this->pageData($shipper, 'create');
    }

    public function editPageData(User $shipper): array
    {
        if (!$this->isShipper($shipper)) {
            throw new RuntimeException("Cet utilisateur n'est pas un expéditeur.");
        }

        $this->applyAutomaticSuspensionTo($shipper);

        return $this->pageData($shipper->fresh(), 'edit');
    }

    public function indexData(string $search = ''): array
    {
        $this->applyAutomaticSuspensions();

        return [
            'shippers' => $this->shippers($search),
            'stats' => [
                'total'     => User::whereIn('role', $this->roleValues())->count(),
                'active'    => User::whereIn('role', $this->roleValues())->where('status', 'active')->count(),
                'pending'   => User::whereIn('role', $this->roleValues())->where('status', 'pending')->count(),
                'inactive'  => User::whereIn('role', $this->roleValues())->where('status', 'inactive')->count(),
                'suspended' => User::whereIn('role', $this->roleValues())->where('status', 'suspended')->count(),
            ],
            'availableDepots' => Depot::query()
                ->active()
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'location', 'region', 'is_default', 'delivery_zone']),
            'filters' => ['search' => $search],
        ];
    }

    public function isShipper(User $shipper): bool
    {
        $this->applyAutomaticSuspensionTo($shipper);

        return in_array($shipper->role, $this->roleValues(), true);
    }

    public function detailData(User $shipper, string $portal = 'admin'): array
    {
        $this->applyAutomaticSuspensionTo($shipper);
        $shipper->loadMissing(['depots:id,name,code,location']);
        $isSelfPortal = $portal === 'shipper';

        $ordersQuery = Order::query()->where('shipper_id', $shipper->id);
        $returnStatuses = $this->returnStatuses();

        $summary = (clone $ordersQuery)
            ->selectRaw('COUNT(*) as total_orders')
            ->selectRaw('COALESCE(SUM(total), 0) as total_amount')
            ->selectRaw("SUM(CASE WHEN order_status IN ('En attente', 'Au dépôt', 'En livraison') THEN 1 ELSE 0 END) as active_orders")
            ->selectRaw("SUM(CASE WHEN order_status = 'Livré' THEN 1 ELSE 0 END) as delivered_orders")
            ->selectRaw("COALESCE(SUM(CASE WHEN order_status = 'Livré' THEN total ELSE 0 END), 0) as delivered_amount")
            ->selectRaw("SUM(CASE WHEN order_status = 'À vérifier' THEN 1 ELSE 0 END) as to_verify_orders")
            ->selectRaw("SUM(CASE WHEN order_status IN ('Retour', 'Retour dépôt', 'Retour final', 'Retour reçu', 'Inter-retour', 'Retourné') THEN 1 ELSE 0 END) as return_orders")
            ->selectRaw("COALESCE(SUM(CASE WHEN order_status IN ('Retour', 'Retour dépôt', 'Retour final', 'Retour reçu', 'Inter-retour', 'Retourné') THEN total ELSE 0 END), 0) as return_amount")
            ->first();

        $statusBreakdown = (clone $ordersQuery)
            ->selectRaw('order_status, COUNT(*) as orders_count, COALESCE(SUM(total), 0) as total_amount')
            ->groupBy('order_status')
            ->get()
            ->keyBy('order_status');

        $paymentBreakdown = (clone $ordersQuery)
            ->selectRaw('payment_status, COUNT(*) as orders_count, COALESCE(SUM(total), 0) as total_amount')
            ->groupBy('payment_status')
            ->get()
            ->keyBy('payment_status');

        $paymentSummary = PaymentOperation::query()
            ->where('shipper_id', $shipper->id)
            ->selectRaw('COUNT(*) as total_operations')
            ->selectRaw("SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open_operations")
            ->selectRaw("SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed_operations")
            ->selectRaw('COALESCE(SUM(shipper_payment), 0) as shipper_payment_total')
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'open' THEN shipper_payment ELSE 0 END), 0) as shipper_payment_pending")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'closed' THEN shipper_payment ELSE 0 END), 0) as shipper_payment_closed")
            ->first();

        $returnSummary = ReturnOperation::query()
            ->where('shipper_id', $shipper->id)
            ->selectRaw('COUNT(*) as total_operations')
            ->selectRaw("SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open_operations")
            ->selectRaw("SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed_operations")
            ->selectRaw("SUM(CASE WHEN status = 'received' THEN 1 ELSE 0 END) as received_operations")
            ->first();

        $cityBreakdown = (clone $ordersQuery)
            ->selectRaw("COALESCE(NULLIF(city, ''), 'Sans ville') as city_name")
            ->selectRaw('COUNT(*) as orders_count')
            ->selectRaw('COALESCE(SUM(total), 0) as total_amount')
            ->selectRaw("SUM(CASE WHEN order_status = 'Livré' THEN 1 ELSE 0 END) as delivered_orders")
            ->groupByRaw("COALESCE(NULLIF(city, ''), 'Sans ville')")
            ->orderByDesc('orders_count')
            ->orderBy('city_name')
            ->limit(8)
            ->get();

        $pickupCityStats = (clone $ordersQuery)
            ->get(['city', 'order_status', 'sub_status'])
            ->groupBy(fn (Order $order) => trim((string) $order->city) !== '' ? trim((string) $order->city) : 'Sans ville')
            ->map(function ($orders, string $cityName) use ($shipper, $isSelfPortal) {
                $createdOrders = $orders->count();
                $cancelledOrders = $orders->filter(
                    fn (Order $order) => $this->isCancelledOrderStatus(
                        (string) $order->order_status,
                        (string) ($order->sub_status ?? '')
                    )
                )->count();
                $pickedUpOrders = $orders->filter(
                    fn (Order $order) => $this->isPickedUpOrderStatus(
                        (string) $order->order_status,
                        (string) ($order->sub_status ?? '')
                    )
                )->count();
                $deliveredOrders = $orders->filter(
                    fn (Order $order) => $this->isDeliveredOrderStatus((string) $order->order_status)
                )->count();
                $returnedOrders = $orders->filter(
                    fn (Order $order) => $this->isReturnedOrderStatus((string) $order->order_status)
                )->count();

                return [
                    'city_name' => $cityName,
                    'created_orders' => $createdOrders,
                    'picked_up_orders' => $pickedUpOrders,
                    'cancelled_orders' => $cancelledOrders,
                    'delivered_rate' => $createdOrders > 0 ? round(($deliveredOrders / $createdOrders) * 100, 1) : 0.0,
                    'return_rate' => $createdOrders > 0 ? round(($returnedOrders / $createdOrders) * 100, 1) : 0.0,
                    'detail_url' => route(
                        $isSelfPortal ? 'shipper.orders.index' : 'admin.orders.index',
                        array_filter([
                            'shipper_id' => $isSelfPortal ? null : $shipper->id,
                            'search' => $cityName !== 'Sans ville' ? $cityName : null,
                        ], fn ($value) => $value !== null)
                    ),
                ];
            })
            ->sortBy([
                ['created_orders', 'desc'],
                ['city_name', 'asc'],
            ])
            ->values()
            ->take(10);

        $integrationBreakdown = Order::query()
            ->leftJoin('integrations', 'orders.integration_id', '=', 'integrations.id')
            ->where('orders.shipper_id', $shipper->id)
            ->selectRaw("COALESCE(integrations.name, NULLIF(orders.integration_name, ''), 'Sans integration') as integration_label")
            ->selectRaw('COUNT(*) as orders_count')
            ->selectRaw('COALESCE(SUM(orders.total), 0) as total_amount')
            ->selectRaw("SUM(CASE WHEN orders.order_status = 'Livré' THEN 1 ELSE 0 END) as delivered_orders")
            ->selectRaw("SUM(CASE WHEN orders.order_status IN ('Retour', 'Retour dépôt', 'Retour final', 'Retour reçu', 'Inter-retour', 'Retourné') THEN 1 ELSE 0 END) as return_orders")
            ->selectRaw("SUM(CASE WHEN orders.integration_payment_confirmed_at IS NOT NULL OR orders.integration_status IN ('payment_confirmed', 'paid') THEN 1 ELSE 0 END) as partner_paid_orders")
            ->groupByRaw("COALESCE(integrations.name, NULLIF(orders.integration_name, ''), 'Sans integration')")
            ->orderByDesc('orders_count')
            ->orderBy('integration_label')
            ->limit(6)
            ->get();

        $recentOrders = (clone $ordersQuery)
            ->with(['integration:id,name,short_name'])
            ->latest('created_at')
            ->latest('id')
            ->take(12)
            ->get();

        $recentPaymentOperations = PaymentOperation::query()
            ->where('shipper_id', $shipper->id)
            ->with(['openedBy:id,name', 'closedBy:id,name'])
            ->withCount('orders')
            ->latest('opened_at')
            ->latest('id')
            ->take(6)
            ->get();

        $recentReturnOperations = ReturnOperation::query()
            ->where('shipper_id', $shipper->id)
            ->with(['openedBy:id,name', 'closedBy:id,name', 'receivedBy:id,name'])
            ->withCount('orders')
            ->latest('opened_at')
            ->latest('id')
            ->take(6)
            ->get();

        $recentActivity = collect()
            ->merge($recentOrders->map(function (Order $order) use ($shipper, $isSelfPortal) {
                return [
                    'type' => 'order',
                    'sort_at' => $order->updated_at ?? $order->created_at,
                    'icon' => 'package',
                    'tone' => match ($order->order_status) {
                        'En attente' => 'status-pending',
                        'Au dépôt', 'Au dÃ©pÃ´t' => 'status-depot',
                        'En livraison' => 'status-delivery',
                        'À vérifier', 'Ã€ vÃ©rifier' => 'status-verify',
                        'Livré', 'LivrÃ©' => 'status-success',
                        default => 'status-return',
                    },
                    'title' => 'Commande #' . $order->id . ' - ' . $order->client_name,
                    'subtitle' => ($order->order_status ?: 'Statut -') . ' | ' . ($order->payment_status ?: 'Paiement -'),
                    'meta' => ($order->city ?: 'Ville -') . ' | ' . number_format((float) $order->total, 2, '.', ' ') . ' DT',
                    'url' => route(
                        $isSelfPortal ? 'shipper.orders.index' : 'admin.orders.index',
                        array_filter([
                            'shipper_id' => $isSelfPortal ? null : $shipper->id,
                            'open_order' => $order->id,
                        ], fn ($value) => $value !== null)
                    ),
                ];
            }))
            ->merge($recentPaymentOperations->map(function (PaymentOperation $operation) use ($isSelfPortal) {
                return [
                    'type' => 'payment',
                    'sort_at' => $operation->closed_at ?? $operation->opened_at ?? $operation->created_at,
                    'icon' => 'cash-banknote',
                    'tone' => $operation->status === 'open' ? 'payment-pending' : 'payment-paid',
                    'title' => 'Lot paiement #' . $operation->id,
                    'subtitle' => strtoupper((string) $operation->status) . ' | ' . number_format((int) $operation->orders_count, 0, ',', ' ') . ' commandes',
                    'meta' => number_format((float) $operation->shipper_payment, 2, '.', ' ') . ' DT',
                    'url' => $isSelfPortal
                        ? route('shipper.payments.index')
                        : route('admin.payments.show', $operation),
                ];
            }))
            ->merge($recentReturnOperations->map(function (ReturnOperation $operation) use ($isSelfPortal) {
                return [
                    'type' => 'return',
                    'sort_at' => $operation->received_at ?? $operation->closed_at ?? $operation->opened_at ?? $operation->created_at,
                    'icon' => 'arrow-back-up',
                    'tone' => $operation->status === 'received' ? 'status-success' : ($operation->status === 'closed' ? 'status-verify' : 'status-return'),
                    'title' => 'Lot retour #' . $operation->id,
                    'subtitle' => strtoupper((string) $operation->status) . ' | ' . number_format((int) $operation->orders_count, 0, ',', ' ') . ' commandes',
                    'meta' => optional($operation->received_at ?? $operation->closed_at ?? $operation->opened_at)->format('d/m/Y H:i') ?: '-',
                    'url' => $isSelfPortal
                        ? route('shipper.returns.index')
                        : route('admin.returns.show', $operation),
                ];
            }))
            ->sortByDesc(fn (array $entry) => $entry['sort_at']?->getTimestamp() ?? 0)
            ->take(6)
            ->values()
            ->all();

        return [
            'shipper' => $shipper,
            'summary' => [
                'total_orders' => (int) ($summary->total_orders ?? 0),
                'total_amount' => (float) ($summary->total_amount ?? 0),
                'active_orders' => (int) ($summary->active_orders ?? 0),
                'delivered_orders' => (int) ($summary->delivered_orders ?? 0),
                'delivered_amount' => (float) ($summary->delivered_amount ?? 0),
                'to_verify_orders' => (int) ($summary->to_verify_orders ?? 0),
                'return_orders' => (int) ($summary->return_orders ?? 0),
                'return_amount' => (float) ($summary->return_amount ?? 0),
                'paid_orders' => (int) ($paymentBreakdown->get('Payé')->orders_count ?? 0),
                'paid_amount' => (float) ($paymentBreakdown->get('Payé')->total_amount ?? 0),
            ],
            'operationalLanes' => [
                $this->lane('En attente', 'En attente', $statusBreakdown, $shipper->id, 'status-pending', $portal),
                $this->lane('Au depot', 'Au dépôt', $statusBreakdown, $shipper->id, 'status-depot', $portal),
                $this->lane('En livraison', 'En livraison', $statusBreakdown, $shipper->id, 'status-delivery', $portal),
                $this->lane('A verifier', 'À vérifier', $statusBreakdown, $shipper->id, 'status-verify', $portal),
                $this->lane('Livrees', 'Livré', $statusBreakdown, $shipper->id, 'status-success', $portal),
                [
                    'label' => 'Retours',
                    'status' => 'returns',
                    'count' => (int) ($summary->return_orders ?? 0),
                    'total_amount' => (float) ($summary->return_amount ?? 0),
                    'url' => route(
                        $isSelfPortal ? 'shipper.orders.index' : 'admin.orders.index',
                        array_filter([
                            'shipper_id' => $isSelfPortal ? null : $shipper->id,
                            'dashboard_scope' => 'returns',
                        ], fn ($value) => $value !== null)
                    ),
                    'tone' => 'status-return',
                ],
            ],
            'returnStages' => collect($returnStatuses)
                ->map(fn (string $status) => $this->lane($status, $status, $statusBreakdown, $shipper->id, 'status-return', $portal))
                ->all(),
            'paymentStages' => [
                $this->paymentLane('Non paye', 'Non payé', $paymentBreakdown, $shipper->id, 'payment-unpaid', $portal),
                $this->paymentLane('En attente', 'En attente', $paymentBreakdown, $shipper->id, 'payment-pending', $portal),
                $this->paymentLane('Paye', 'Payé', $paymentBreakdown, $shipper->id, 'payment-paid', $portal),
            ],
            'paymentSummary' => [
                'total_operations' => (int) ($paymentSummary->total_operations ?? 0),
                'open_operations' => (int) ($paymentSummary->open_operations ?? 0),
                'closed_operations' => (int) ($paymentSummary->closed_operations ?? 0),
                'shipper_payment_total' => (float) ($paymentSummary->shipper_payment_total ?? 0),
                'shipper_payment_pending' => (float) ($paymentSummary->shipper_payment_pending ?? 0),
                'shipper_payment_closed' => (float) ($paymentSummary->shipper_payment_closed ?? 0),
            ],
            'returnSummary' => [
                'total_operations' => (int) ($returnSummary->total_operations ?? 0),
                'open_operations' => (int) ($returnSummary->open_operations ?? 0),
                'closed_operations' => (int) ($returnSummary->closed_operations ?? 0),
                'received_operations' => (int) ($returnSummary->received_operations ?? 0),
            ],
            'statusBreakdown' => $statusBreakdown,
            'paymentBreakdown' => $paymentBreakdown,
            'pickupCityStats' => $pickupCityStats,
            'cityBreakdown' => $cityBreakdown,
            'integrationBreakdown' => $integrationBreakdown,
            'recentOrders' => $recentOrders,
            'recentPaymentOperations' => $recentPaymentOperations,
            'recentReturnOperations' => $recentReturnOperations,
            'recentActivity' => $recentActivity,
            'links' => [
                'back' => $isSelfPortal ? route('shipper.dashboard') : route('admin.shippers.index'),
                'orders' => $isSelfPortal
                    ? route('shipper.orders.index')
                    : route('admin.orders.index', ['shipper_id' => $shipper->id]),
                'payments' => $isSelfPortal
                    ? route('shipper.payments.index')
                    : route('admin.payments.create', ['shipper_id' => $shipper->id]),
                'returns' => $isSelfPortal
                    ? route('shipper.returns.index')
                    : route('admin.returns.index', ['shipper_id' => $shipper->id]),
                'orders_route' => $isSelfPortal ? 'shipper.orders.index' : 'admin.orders.index',
                'orders_query' => $isSelfPortal ? [] : ['shipper_id' => $shipper->id],
            ],
            'layoutName' => 'layouts.admin',
            'isSelfPortal' => $isSelfPortal,
        ];
    }

    public function create(array $validated): User
    {
        return DB::transaction(function () use ($validated) {
            $shipper = new User();
            $this->fillShipper($shipper, $validated);
            $shipper->role = 'expediteur';
            $shipper->email_verified_at = now();
            $shipper->password = Hash::make($validated['password']);
            $this->applyStatusDates($shipper, null, true);
            $shipper->save();

            $this->syncDocuments($shipper, $validated);
            $shipper->depots()->sync($this->resolveDepotIdsForCity($shipper->city));

            return $shipper->fresh(['depots']);
        });
    }

    public function update(User $shipper, array $validated): bool
    {
        if (!in_array($shipper->role, $this->roleValues(), true)) {
            return false;
        }

        DB::transaction(function () use ($shipper, $validated) {
            $previousStatus = (string) $shipper->status;
            $this->fillShipper($shipper, $validated);

            if (!empty($validated['password'])) {
                $shipper->password = Hash::make($validated['password']);
            }

            $this->applyStatusDates($shipper, $previousStatus, true);
            $shipper->save();
            $this->syncDocuments($shipper, $validated);
            $shipper->depots()->sync($this->resolveDepotIdsForCity($shipper->city));
        });

        return true;
    }

    public function delete(User $shipper): bool
    {
        if (!in_array($shipper->role, $this->roleValues(), true)) {
            return false;
        }

        DB::transaction(function () use ($shipper) {
            foreach ($this->shipperDocumentPaths($shipper) as $path) {
                Storage::disk('public')->delete($path);
            }

            $shipper->depots()->detach();
            $shipper->delete();
        });

        return true;
    }

    public function toggleStatus(User $shipper): bool
    {
        if (!in_array($shipper->role, $this->roleValues(), true)) {
            return false;
        }

        return $this->setStatus($shipper, $shipper->status === 'active' ? 'inactive' : 'active');
    }

    public function setStatus(User $shipper, string $status): bool
    {
        if (!in_array($shipper->role, $this->roleValues(), true)) {
            return false;
        }

        $previousStatus = (string) $shipper->status;
        $shipper->status = $status;
        $this->applyStatusDates($shipper, $previousStatus, true);
        $shipper->save();

        return true;
    }

    public function touchActivity(User $shipper): void
    {
        if (!$this->isShipper($shipper)) {
            return;
        }

        $shipper->forceFill([
            'last_shipper_activity_at' => now(),
        ]);

        if ((string) $shipper->status === 'suspended') {
            $shipper->status = 'active';
            $shipper->suspended_at = null;
            $shipper->deactivated_at = null;
            $shipper->activated_at = $shipper->activated_at ?? now();
        }

        $shipper->save();
    }

    public static function cityOptions(): array
    {
        return [
            'Ariana',
            'Beja',
            'Ben Arous',
            'Bizerte',
            'Gabes',
            'Gafsa',
            'Jendouba',
            'Kairouan',
            'Kasserine',
            'Kebili',
            'Kef',
            'Mahdia',
            'La Manouba',
            'Medenine',
            'Monastir',
            'Nabeul',
            'Sfax',
            'Sidi Bouzid',
            'Siliana',
            'Sousse',
            'Tataouine',
            'Tozeur',
            'Tunis',
            'Zaghouan',
        ];
    }

    private function fillShipper(User $shipper, array $validated): void
    {
        $shipper->name = $validated['name'];
        $shipper->email = $validated['email'];
        $shipper->phone = $validated['phone'] ?? null;
        $shipper->address = $validated['address'] ?? null;
        $shipper->city = $validated['city'] ?? null;
        $shipper->cin = $validated['cin'] ?? null;
        $shipper->vat_number = $validated['vat_number'] ?? null;
        $shipper->rib_number = $validated['rib_number'] ?? null;
        $shipper->status = $validated['status'];
        $shipper->delivered_rate = $validated['delivered_rate'];
        $shipper->returned_rate = $validated['returned_rate'];
        $shipper->tax_rate = $validated['tax_rate'];
        $shipper->shipper_extra_fee = $validated['shipper_extra_fee'] ?? 0;
        $shipper->shipper_payment_type = $validated['shipper_payment_type'] ?? 'virement';
        $shipper->shipper_payment_frequency = $validated['shipper_payment_frequency'] ?? 'weekly';
        $shipper->governorate_delivery_rates = $this->normalizeGovernorateRates($validated['governorate_delivery_rates'] ?? []);
        $shipper->governorate_return_rates = $this->normalizeGovernorateRates($validated['governorate_return_rates'] ?? []);
    }

    private function shippers(string $search): LengthAwarePaginator
    {
        $shippersQuery = User::query()
            ->with(['depots:id,name,code,location'])
            ->whereIn('role', $this->roleValues());

        if ($search !== '') {
            $shippersQuery->where(function ($query) use ($search) {
                $query->where('id', $search)
                    ->orWhere('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%')
                    ->orWhere('cin', 'like', '%' . $search . '%')
                    ->orWhere('address', 'like', '%' . $search . '%')
                    ->orWhere('vat_number', 'like', '%' . $search . '%')
                    ->orWhereHas('depots', function ($depotQuery) use ($search) {
                        $depotQuery->where('name', 'like', '%' . $search . '%')
                            ->orWhere('code', 'like', '%' . $search . '%');
                    });
            });
        }

        return $shippersQuery
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();
    }

    private function pageData(User $shipper, string $mode): array
    {
        $shipper->loadMissing([
            'depots' => fn ($query) => $query->orderByDesc('is_default')->orderBy('name'),
        ]);

        $availableDepots = Depot::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'location', 'region', 'delivery_zone', 'is_default']);

        return [
            'shipper' => $shipper,
            'pageMode' => $mode,
            'cityOptions' => self::cityOptions(),
            'statusOptions' => [
                ['value' => 'active', 'label' => 'Actif'],
                ['value' => 'inactive', 'label' => 'Inactif'],
                ['value' => 'suspended', 'label' => 'Suspendu'],
            ],
            'availableDepots' => $availableDepots,
            'matchingDepots' => $this->matchingDepotsForCity($shipper->city),
            'paymentTypeOptions' => $this->paymentTypeOptions(),
            'paymentFrequencyOptions' => $this->paymentFrequencyOptions(),
            'deliveryGovernorateRates' => $this->governorateRatesForForm($shipper->governorate_delivery_rates ?? []),
            'returnGovernorateRates' => $this->governorateRatesForForm($shipper->governorate_return_rates ?? []),
            'documentUrls' => [
                'identity' => $this->documentUrl($shipper->shipper_identity_document_path),
                'vat' => $this->documentUrl($shipper->shipper_vat_document_path),
                'rib' => $this->documentUrl($shipper->shipper_rib_document_path),
            ],
        ];
    }

    public function paymentTypeOptions(): array
    {
        return [
            ['value' => 'virement', 'label' => 'Virement'],
            ['value' => 'especes', 'label' => 'Especes'],
            ['value' => 'cheque', 'label' => 'Cheque'],
        ];
    }

    public function paymentFrequencyOptions(): array
    {
        return [
            ['value' => 'daily', 'label' => 'Journalier'],
            ['value' => 'twice_weekly', 'label' => '2 fois par semaine'],
            ['value' => 'weekly', 'label' => '1 fois par semaine'],
        ];
    }

    private function matchingDepotsForCity(?string $city): EloquentCollection
    {
        $city = trim((string) $city);

        if ($city === '') {
            return new EloquentCollection();
        }

        $matched = Depot::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'location', 'region', 'delivery_zone', 'is_default'])
            ->filter(fn (Depot $depot) => $this->depotCoversCity($depot, $city))
            ->values();

        if ($matched->isNotEmpty()) {
            return new EloquentCollection($matched->all());
        }

        $defaultDepot = Depot::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->first(['id', 'name', 'code', 'location', 'region', 'delivery_zone', 'is_default']);

        return $defaultDepot ? new EloquentCollection([$defaultDepot]) : new EloquentCollection();
    }

    private function resolveDepotIdsForCity(?string $city): array
    {
        return $this->matchingDepotsForCity($city)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    private function depotCoversCity(Depot $depot, string $city): bool
    {
        $normalizedCity = $this->normalizeGovernorateName($city);

        return collect($this->depotCoverageZones($depot))->contains($normalizedCity)
            || $this->normalizeGovernorateName((string) $depot->region) === $normalizedCity
            || $this->normalizeGovernorateName((string) $depot->location) === $normalizedCity;
    }

    private function governorateRatesForForm(array $rates): array
    {
        return collect(self::cityOptions())
            ->mapWithKeys(function (string $city) use ($rates) {
                $matchingValue = collect($rates)
                    ->first(fn ($value, $key) => $this->normalizeGovernorateName((string) $key) === $this->normalizeGovernorateName($city));

                return [$city => $matchingValue];
            })
            ->all();
    }

    private function normalizeGovernorateRates(array $rates): array
    {
        return collect($rates)
            ->mapWithKeys(function ($value, $key) {
                $city = collect(self::cityOptions())
                    ->first(fn (string $option) => $this->normalizeGovernorateName($option) === $this->normalizeGovernorateName((string) $key));

                if ($city === null || $value === null || $value === '') {
                    return [];
                }

                return [$city => (float) $value];
            })
            ->all();
    }

    private function depotCoverageZones(Depot $depot): array
    {
        $rawZones = $depot->delivery_zone;

        if (is_array($rawZones)) {
            $zones = $rawZones;
        } else {
            $decoded = json_decode((string) $rawZones, true);
            $zones = is_array($decoded)
                ? $decoded
                : (preg_split('/\s*\|\s*|\s*,\s*/', (string) $rawZones) ?: []);
        }

        return collect($zones)
            ->flatten()
            ->map(fn ($zone) => $this->normalizeGovernorateName((string) $zone))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function normalizeGovernorateName(string $value): string
    {
        return mb_strtolower(trim($value));
    }

    private function syncDocuments(User $shipper, array $validated): void
    {
        $this->storeDocumentIfUploaded($shipper, $validated['shipper_identity_document'] ?? null, 'shipper_identity_document_path', 'shippers/' . $shipper->id . '/identity');
        $this->storeDocumentIfUploaded($shipper, $validated['shipper_vat_document'] ?? null, 'shipper_vat_document_path', 'shippers/' . $shipper->id . '/vat');
        $this->storeDocumentIfUploaded($shipper, $validated['shipper_rib_document'] ?? null, 'shipper_rib_document_path', 'shippers/' . $shipper->id . '/rib');
    }

    private function storeDocumentIfUploaded(User $shipper, mixed $file, string $attribute, string $directory): void
    {
        if (!$file instanceof UploadedFile) {
            return;
        }

        if ($shipper->{$attribute}) {
            Storage::disk('public')->delete((string) $shipper->{$attribute});
        }

        $shipper->{$attribute} = $file->store($directory, 'public');
        $shipper->save();
    }

    private function shipperDocumentPaths(User $shipper): array
    {
        return collect([
            $shipper->shipper_identity_document_path,
            $shipper->shipper_vat_document_path,
            $shipper->shipper_rib_document_path,
        ])->filter()->values()->all();
    }

    private function documentUrl(?string $path): ?string
    {
        $path = trim((string) $path);

        return $path !== '' ? asset('storage/' . $path) : null;
    }

    private function applyStatusDates(User $shipper, ?string $previousStatus, bool $manualChange = false): void
    {
        if ($shipper->status === 'active') {
            $shipper->suspended_at = null;
            $shipper->deactivated_at = null;

            if ($previousStatus !== 'active' || $shipper->activated_at === null) {
                $shipper->activated_at = now();
            }

            if ($manualChange && $shipper->last_shipper_activity_at === null) {
                $shipper->last_shipper_activity_at = now();
            }

            return;
        }

        if ($shipper->status === 'suspended') {
            $shipper->suspended_at = $shipper->suspended_at ?? now();
            $shipper->deactivated_at = $shipper->deactivated_at ?? now();

            return;
        }

        $shipper->suspended_at = null;

        if ($previousStatus === 'active' || $shipper->deactivated_at === null) {
            $shipper->deactivated_at = now();
        }
    }

    private function applyAutomaticSuspensions(): void
    {
        User::query()
            ->whereIn('role', $this->roleValues())
            ->where('status', 'active')
            ->get()
            ->each(fn (User $shipper) => $this->applyAutomaticSuspensionTo($shipper));
    }

    private function applyAutomaticSuspensionTo(User $shipper): void
    {
        if (!in_array((string) $shipper->role, $this->roleValues(), true)) {
            return;
        }

        if ((string) $shipper->status !== 'active') {
            return;
        }

        // Priorité : activité explicite, sinon dernière commande
        // On N'utilise PAS created_at comme fallback : un nouveau compte sans activité ne doit pas être suspendu
        $lastActivityAt = $shipper->last_shipper_activity_at
            ?? Order::query()->where('shipper_id', $shipper->id)->max('updated_at');

        if ($lastActivityAt === null) {
            // Aucune activité et aucune commande → nouveau compte, pas de suspension
            return;
        }

        $lastActivityAt = $lastActivityAt instanceof Carbon ? $lastActivityAt : Carbon::parse((string) $lastActivityAt);

        if ($lastActivityAt->lte(now()->subDays(60))) {
            $shipper->forceFill([
                'status' => 'suspended',
                'suspended_at' => now(),
                'deactivated_at' => now(),
                'last_shipper_activity_at' => $lastActivityAt,
            ])->save();
        }
    }

    private function lane(string $label, string $status, $statusBreakdown, int $shipperId, string $tone, string $portal = 'admin'): array
    {
        $row = $statusBreakdown->get($status);
        $isSelfPortal = $portal === 'shipper';

        return [
            'label' => $label,
            'status' => $status,
            'count' => (int) ($row->orders_count ?? 0),
            'total_amount' => (float) ($row->total_amount ?? 0),
            'url' => route(
                $isSelfPortal ? 'shipper.orders.index' : 'admin.orders.index',
                array_filter([
                    'shipper_id' => $isSelfPortal ? null : $shipperId,
                    'status' => $status,
                ], fn ($value) => $value !== null)
            ),
            'tone' => $tone,
        ];
    }

    private function paymentLane(string $label, string $status, $paymentBreakdown, int $shipperId, string $tone, string $portal = 'admin'): array
    {
        $row = $paymentBreakdown->get($status);
        $isSelfPortal = $portal === 'shipper';

        return [
            'label' => $label,
            'status' => $status,
            'count' => (int) ($row->orders_count ?? 0),
            'total_amount' => (float) ($row->total_amount ?? 0),
            'url' => route(
                $isSelfPortal ? 'shipper.orders.index' : 'admin.orders.index',
                array_filter([
                    'shipper_id' => $isSelfPortal ? null : $shipperId,
                    'payment_status' => $status,
                ], fn ($value) => $value !== null)
            ),
            'tone' => $tone,
        ];
    }

    private function returnStatuses(): array
    {
        return ['Retour', 'Retour dépôt', 'Retour final', 'Retour reçu'];
    }
    private function isCancelledOrderStatus(string $status, string $subStatus = ''): bool
    {
        $normalized = mb_strtolower(trim($status . ' ' . $subStatus));

        return str_contains($normalized, 'annul')
            || str_contains($normalized, 'cancel')
            || str_contains($normalized, 'echec')
            || str_contains($normalized, 'refus');
    }

    private function isDeliveredOrderStatus(string $status): bool
    {
        return str_contains(mb_strtolower($status), 'livr');
    }

    private function isReturnedOrderStatus(string $status): bool
    {
        $normalized = mb_strtolower($status);

        return str_contains($normalized, 'retour')
            || str_contains($normalized, 'retourn');
    }

    private function isPickedUpOrderStatus(string $status, string $subStatus = ''): bool
    {
        if ($this->isCancelledOrderStatus($status, $subStatus)) {
            return false;
        }

        return !str_contains(mb_strtolower($status), 'attente');
    }
}
