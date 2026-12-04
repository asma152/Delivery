<?php

namespace App\Http\Controllers\Admin\Orders;

use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\UpdateOrderStatusRequest;
use App\Models\Depot;
use App\Models\Integration;
use App\Models\Order;
use App\Models\OrderHistory;
use App\Models\User;
use App\Services\Orders\OrderWorkflowService;
use App\Support\Roles\RoleCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class OrderController extends Controller
{
    public function __construct(private readonly OrderWorkflowService $orderWorkflow)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $openOrderId = max(0, $request->integer('open_order'));
        $dashboardScope = (string) $request->string('dashboard_scope');
        $dashboardScopeMeta = $this->dashboardScopeMeta($dashboardScope);

        $ordersQuery = Order::query()
            ->with([
                'shipper:id,name,email,phone,delivered_rate,returned_rate,tax_rate',
                'exchangeSource:id,client_name,phone,city,order_status,external_barcode',
                'histories' => function ($query) {
                    $query->with('actor:id,name');
                },
            ]);

        if ($dashboardScopeMeta !== null) {
            $this->applyDashboardScope($ordersQuery, $dashboardScope);
        }

        if ($search !== '') {
            $ordersQuery->where(function ($query) use ($search) {
                $query->where('client_name', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%')
                    ->orWhere('city', 'like', '%' . $search . '%')
                    ->orWhere('sender', 'like', '%' . $search . '%')
                    ->orWhere('external_barcode', 'like', '%' . $search . '%')
                    ->orWhere('integration_barcode', 'like', '%' . $search . '%')
                    ->orWhere('internal_reference', 'like', '%' . $search . '%');

                if (is_numeric($search)) {
                    $query->orWhere('id', (int) $search);
                }
            });
        }

        $status = (string) $request->string('status');
        if ($status !== '' && in_array($status, $this->availableStatusOptions(), true)) {
            $ordersQuery->where('order_status', $status);
        }

        $paymentStatus = (string) $request->string('payment_status');
        if ($paymentStatus !== '' && in_array($paymentStatus, $this->availablePaymentStatusOptions(), true)) {
            $ordersQuery->where('payment_status', $paymentStatus);
        }

        $shipperId = $request->integer('shipper_id');
        if ($shipperId > 0) {
            $ordersQuery->where('shipper_id', $shipperId);
        }

        $integrationFilter = (string) $request->string('integration');
        if ($integrationFilter === 'with') {
            $ordersQuery->whereNotNull('integration_name')
                ->where('integration_name', '!=', 'No Integration');
        } elseif ($integrationFilter === 'without') {
            $ordersQuery->where(function ($query) {
                $query->whereNull('integration_name')
                    ->orWhere('integration_name', 'No Integration');
            });
        }

        $filteredSummary = [
            'count' => (clone $ordersQuery)->count(),
            'total' => (clone $ordersQuery)->sum('total'),
        ];

        $orders = $ordersQuery
            ->latest('created_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $shippers = $this->shippersQuery()
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'email',
                'phone',
                'delivered_rate',
                'returned_rate',
                'tax_rate',
            ]);

        $depotSelectOptions = Depot::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'location', 'is_default']);

        $summary = [
            'createdToday' => Order::whereDate('created_at', today())->count(),
            'pending' => Order::where('order_status', 'En attente')->count(),
            'inDelivery' => Order::where('order_status', 'En livraison')->count(),
            'deliveredToday' => $this->deliveredTodayCount(),
        ];

        return view('admin.orders.index', [
            'orders' => $orders,
            'ordersPayload' => $orders->getCollection()->map(fn (Order $order) => $this->serializeOrder($order))->values(),
            'summary' => $summary,
            'shippers' => $shippers,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'payment_status' => $paymentStatus,
                'shipper_id' => $shipperId > 0 ? (string) $shipperId : '',
                'integration' => $integrationFilter,
                'dashboard_scope' => $dashboardScope,
            ],
            'statusOptions' => $this->availableStatusOptions(),
            'paymentStatusOptions' => $this->availablePaymentStatusOptions(),
            'paymentMethodOptions' => $this->paymentMethodOptions(),
            'integrationOptions' => $this->integrationOptions(),
            'depotOptions' => $this->depotOptions(),
            'depotSelectOptions' => $depotSelectOptions,
            'cityOptions' => $this->cityOptions(),
            'packageTypeOptions' => $this->packageTypeOptions(),
            'dashboardScope' => $dashboardScope,
            'dashboardScopeMeta' => $dashboardScopeMeta,
            'filteredSummary' => $filteredSummary,
            'openOrderId' => $openOrderId > 0 ? $openOrderId : null,
            'localityOptions' => $this->localityOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateEditablePayload($request, true);

        try {
            $this->orderWorkflow->create($validated);
        } catch (RuntimeException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.orders.index')
            ->with('success', 'Commande creee avec succes.');
    }

    public function import(Request $request): RedirectResponse
    {
        $shipperRule = Rule::exists('users', 'id')->where(function ($query) {
            $query->whereIn('role', RoleCatalog::shipperPortalValues());
        });

        $depotRule = Rule::exists('depots', 'id')->where(function ($query) {
            $query->where('status', 'active');
        });

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,xlsx,xls', 'max:5120'],
            'default_shipper_id' => ['nullable', 'integer', $shipperRule],
            'default_depot_id' => ['nullable', 'integer', $depotRule],
            'form_context' => ['nullable', 'string'],
        ]);

        try {
            $result = $this->orderWorkflow->import($request->file('file'), $validated);
        } catch (RuntimeException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.orders.index')
            ->with('success', $this->buildImportSuccessMessage($result));
    }

    public function searchExchangeOrders(Request $request): JsonResponse
    {
        $query = trim((string) $request->string('query'));
        $normalizedQuery = preg_replace('/\s+/', '', $query) ?? $query;
        $exactId = is_numeric($normalizedQuery) ? (int) $normalizedQuery : 0;

        if ($query === '' || (!is_numeric($query) && mb_strlen($query) < 2)) {
            return response()->json(['data' => []]);
        }

        $orders = Order::query()
            ->with(['shipper:id,name,email,phone'])
            ->where(function ($builder) use ($query) {
                $builder->where('client_name', 'like', '%' . $query . '%')
                    ->orWhere('phone', 'like', '%' . $query . '%')
                    ->orWhere('city', 'like', '%' . $query . '%')
                    ->orWhere('sender', 'like', '%' . $query . '%')
                    ->orWhere('external_barcode', 'like', '%' . $query . '%')
                    ->orWhere('integration_barcode', 'like', '%' . $query . '%')
                    ->orWhere('internal_reference', 'like', '%' . $query . '%');

                if (is_numeric($query)) {
                    $builder->orWhere('id', (int) $query);
                }
            })
            ->orderByRaw(
                "case
                    when replace(coalesce(external_barcode, ''), ' ', '') = ? then 0
                    when replace(coalesce(integration_barcode, ''), ' ', '') = ? then 1
                    when replace(coalesce(phone, ''), ' ', '') = ? then 2
                    when coalesce(internal_reference, '') = ? then 3
                    when id = ? then 4
                    else 5
                end",
                [$normalizedQuery, $normalizedQuery, $normalizedQuery, $query, $exactId]
            )
            ->latest('id')
            ->limit(12)
            ->get();

        return response()->json([
            'data' => $orders->map(function (Order $order) {
                return [
                    'id' => $order->id,
                    'display_id' => '#' . str_pad((string) $order->id, 7, '0', STR_PAD_LEFT),
                    'client_name' => $order->client_name,
                    'phone' => $order->phone,
                    'city' => $order->city,
                    'address' => $order->address,
                    'order_status' => $order->order_status,
                    'payment_status' => $order->payment_status,
                    'quantity' => (int) $order->quantity,
                    'package_count' => (int) $order->package_count,
                    'items_count' => (int) $order->items_count,
                    'total' => (float) $order->total,
                    'content' => $order->content,
                    'package_type' => $order->package_type,
                    'internal_reference' => $order->internal_reference,
                    'notes' => $order->notes,
                    'private_note' => $order->private_note,
                    'external_barcode' => $order->external_barcode,
                    'allow_open' => (bool) $order->allow_open,
                    'fragile' => (bool) $order->fragile,
                    'free_delivery' => (bool) $order->free_delivery,
                    'shipper_id' => $order->shipper_id,
                    'shipper_name' => $order->shipper?->name ?? $order->sender,
                    'shipper_email' => $order->shipper?->email,
                ];
            })->values(),
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $validated = $this->validateEditablePayload($request, false, $order);
        $this->orderWorkflow->update($order, $validated);

        return back()->with('success', 'Commande mise a jour avec succes.');
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $this->orderWorkflow->updateStatus($order, $request->validated());

        return back()->with('success', 'Statut de la commande mis a jour.');
    }

    public function updateSensitive(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'current_depot' => ['required', Rule::in($this->depotOptions())],
            'payment_status' => ['required', Rule::in($this->availablePaymentStatusOptions())],
            'payment_method' => ['required', Rule::in($this->paymentMethodOptions())],
            'shipper_delivered_rate' => ['required', 'numeric', 'min:0'],
            'shipper_returned_rate' => ['required', 'numeric', 'min:0'],
            'shipper_tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'integration_name' => ['required', Rule::in($this->integrationOptions())],
            'integration_barcode' => ['nullable', 'string', 'max:255'],
            'integration_delivered_rate' => ['required', 'numeric', 'min:0'],
            'integration_returned_rate' => ['required', 'numeric', 'min:0'],
            'tracking_enabled' => ['nullable', 'boolean'],
            'resend_integration' => ['nullable', 'boolean'],
            'form_context' => ['nullable', 'string'],
        ]);

        $this->orderWorkflow->updateSensitive(
            $order,
            $validated,
            $request->boolean('tracking_enabled'),
            $request->boolean('resend_integration')
        );

        return back()->with('success', 'Champs sensibles mis a jour.');
    }

    public function destroy(Order $order): RedirectResponse
    {
        try {
            $deleted = $this->orderWorkflow->delete($order);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.orders.index')
            ->with('success', "Commande {$deleted['label']} ({$deleted['client']}) supprimee avec succes.");
    }

    private function validateEditablePayload(Request $request, bool $isCreate, ?Order $order = null): array
    {
        $shipperRule = Rule::exists('users', 'id')->where(function ($query) {
            $query->whereIn('role', RoleCatalog::shipperPortalValues());
        });

        return $request->validate([
            'shipper_id' => ['required', 'integer', $shipperRule],
            'exchange_source_order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'is_exchange' => ['nullable', 'boolean'],
            'client_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'city' => ['required', 'string', 'max:255'],
            'locality' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'quantity' => ['required', 'integer', 'min:1'],
            'total' => ['required', 'numeric', 'min:0'],
            'package_count' => ['required', 'integer', 'min:1'],
            'multi_package' => ['nullable', 'boolean'],
            'items_count' => ['nullable', 'integer', 'min:1'],
            'content' => array_merge($isCreate ? ['required'] : ['nullable'], ['string', 'max:2000']),
            'package_type' => array_merge($isCreate ? ['required'] : ['nullable'], ['string', Rule::in($this->packageTypeOptions())]),
            'internal_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'private_note' => ['nullable', 'string', 'max:2000'],
            'external_barcode' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('orders', 'external_barcode')->ignore($order?->id),
            ],
            'allow_open' => ['nullable', 'boolean'],
            'fragile' => ['nullable', 'boolean'],
            'free_delivery' => ['nullable', 'boolean'],
            'form_context' => ['nullable', 'string'],
        ]);
    }

    private function shippersQuery(): Builder
    {
        return User::query()->whereIn('role', RoleCatalog::shipperPortalValues());
    }

    private function availableStatusOptions(): array
    {
        return [
            'En attente',
            'Au dépôt',
            'En livraison',
            'À vérifier',
            'Livré',
            'Retour',
            'Retour dépôt',
            'Retour final',
            'Retour reçu',
            'Inter-dépôt',
            'Inter-retour',
        ];
    }

    private function availablePaymentStatusOptions(): array
    {
        return [
            'Non payé',
            'En attente',
            'Payé',
        ];
    }

    private function paymentMethodOptions(): array
    {
        return ['Cash', 'Carte', 'Virement'];
    }

    private function integrationOptions(): array
    {
        $options = Integration::query()
            ->orderBy('name')
            ->pluck('name')
            ->all();

        return array_values(array_unique(array_merge(['No Integration'], $options, ['Manual API'])));
    }

    private function depotOptions(): array
    {
        $depots = Depot::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        if ($depots->isEmpty()) {
            return ['IZO-1 - Dépôt Wassili Route'];
        }

        return $depots
            ->map(fn (Depot $depot) => $depot->displayLabel())
            ->values()
            ->all();
    }

    private function cityOptions(): array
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
            'Manouba',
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

    private function packageTypeOptions(): array
    {
        return [
            'Petit',
            'Moyen',
            'Grand',
        ];
    }

    private function deliveredTodayCount(): int
    {
        return OrderHistory::query()
            ->whereDate('created_at', today())
            ->where('action', 'status_updated')
            ->get(['order_id', 'field_changes'])
            ->filter(function (OrderHistory $history) {
                return collect($history->field_changes ?? [])->contains(function ($change) {
                    $label = (string) ($change['label'] ?? '');
                    $newValue = $this->normalizeStatusValue((string) ($change['new'] ?? ''));

                    return $label === 'Statut' && $newValue === 'Livré';
                });
            })
            ->pluck('order_id')
            ->unique()
            ->count();
    }

    private function normalizeStatusValue(string $status): string
    {
        $value = trim($status);

        return match ($value) {
            'Livré', utf8_encode('Livré'), utf8_encode(utf8_encode('Livré')) => 'Livré',
            'Au dépôt', utf8_encode('Au dépôt') => 'Au dépôt',
            'Retour dépôt', utf8_encode('Retour dépôt') => 'Retour dépôt',
            'Retour reçu', utf8_encode('Retour reçu') => 'Retour reçu',
            'À vérifier', utf8_encode('À vérifier'), utf8_encode(utf8_encode('À vérifier')) => 'À vérifier',
            'Inter-dépôt', utf8_encode('Inter-dépôt') => 'Inter-dépôt',
            default => $value,
        };
    }

    private function applyDashboardScope(Builder $query, string $scope): void
    {
        match ($scope) {
            'in_delivery' => $query->where('order_status', 'En livraison'),
            'received_depot' => $query->where('order_status', 'Au dépôt'),
            'received_shipper' => $query->where('order_status', 'En attente'),
            'delivered_paid' => $query
                ->where('order_status', 'Livré')
                ->where('payment_status', 'Payé'),
            'to_verify' => $query->where('order_status', 'À vérifier'),
            'returns' => $query->whereIn('order_status', ['Retour dépôt', 'Retour final', 'Retour reçu']),
            default => null,
        };
    }

    private function dashboardScopeMeta(string $scope): ?array
    {
        return match ($scope) {
            'in_delivery' => [
                'title' => 'Commandes en cours de livraison',
                'subtitle' => 'Vue issue du tableau de bord avec uniquement les colis actuellement en livraison.',
                'chip' => 'Filtre dashboard',
                'accent' => 'purple',
            ],
            'received_depot' => [
                'title' => 'Commandes reçues à l’entrepôt',
                'subtitle' => 'Affichage des commandes déjà réceptionnées au dépôt et prêtes pour la suite du flux.',
                'chip' => 'Vue entrepôt',
                'accent' => 'orange',
            ],
            'received_shipper' => [
                'title' => 'Commandes reçues par l’expéditeur',
                'subtitle' => 'Liste des commandes créées et encore en attente de traitement logistique.',
                'chip' => 'Vue expéditeur',
                'accent' => 'blue',
            ],
            'delivered_paid' => [
                'title' => 'Commandes livrées et payées',
                'subtitle' => 'Toutes les commandes finalisées avec paiement confirmé.',
                'chip' => 'Vue encaissement',
                'accent' => 'green',
            ],
            'to_verify' => [
                'title' => 'Commandes à vérifier',
                'subtitle' => 'Commandes en attente de vérification ou de contrôle avant traitement.',
                'chip' => 'Vue contrôle',
                'accent' => 'yellow',
            ],
            'returns' => [
                'title' => 'Commandes retour',
                'subtitle' => 'Regroupement des commandes actuellement en retour dépôt, retour final ou retour reçu.',
                'chip' => 'Vue retour',
                'accent' => 'red',
            ],
            'all_orders' => [
                'title' => 'Toutes les commandes',
                'subtitle' => 'Panorama complet de toutes les commandes enregistrées dans la plateforme.',
                'chip' => 'Vue globale',
                'accent' => 'dark',
            ],
            default => null,
        };
    }

    private function serializeOrder(Order $order): array
    {
        return [
            'id' => $order->id,
            'display_id' => '#' . str_pad((string) $order->id, 7, '0', STR_PAD_LEFT),
            'client_name' => $order->client_name,
            'phone' => $order->phone,
            'city' => $order->city,
            'address' => $order->address,
            'payment_status' => $order->payment_status,
            'payment_method' => $order->payment_method,
            'total' => (float) $order->total,
            'order_status' => $order->order_status,
            'sub_status' => $order->sub_status,
            'sender' => $order->sender,
            'shipper_id' => $order->shipper_id,
            'exchange_source_order_id' => $order->exchange_source_order_id,
            'exchange_source' => $order->exchangeSource ? [
                'id' => $order->exchangeSource->id,
                'display_id' => '#' . str_pad((string) $order->exchangeSource->id, 7, '0', STR_PAD_LEFT),
                'client_name' => $order->exchangeSource->client_name,
                'phone' => $order->exchangeSource->phone,
                'city' => $order->exchangeSource->city,
                'order_status' => $order->exchangeSource->order_status,
                'external_barcode' => $order->exchangeSource->external_barcode,
            ] : null,
            'shipper' => $order->shipper ? [
                'id' => $order->shipper->id,
                'name' => $order->shipper->name,
                'email' => $order->shipper->email,
                'phone' => $order->shipper->phone,
                'delivered_rate' => (float) $order->shipper->delivered_rate,
                'returned_rate' => (float) $order->shipper->returned_rate,
                'tax_rate' => (float) $order->shipper->tax_rate,
            ] : null,
            'is_exchange' => (bool) $order->is_exchange,
            'quantity' => (int) $order->quantity,
            'package_count' => (int) $order->package_count,
            'items_count' => (int) $order->items_count,
            'content' => $order->content,
            'package_type' => $order->package_type,
            'internal_reference' => $order->internal_reference,
            'notes' => $order->notes,
            'private_note' => $order->private_note,
            'external_barcode' => $order->external_barcode,
            'allow_open' => (bool) $order->allow_open,
            'fragile' => (bool) $order->fragile,
            'free_delivery' => (bool) $order->free_delivery,
            'current_depot' => $order->current_depot,
            'shipper_delivered_rate' => (float) $order->shipper_delivered_rate,
            'shipper_returned_rate' => (float) $order->shipper_returned_rate,
            'shipper_tax_rate' => (float) $order->shipper_tax_rate,
            'integration_id' => $order->integration_id,
            'integration_status' => $order->integration_status,
            'integration_name' => $order->integration_name,
            'integration_barcode' => $order->integration_barcode,
            'integration_sent_at' => optional($order->integration_sent_at)?->format('d/m/Y H:i:s'),
            'integration_received_at' => optional($order->integration_received_at)?->format('d/m/Y H:i:s'),
            'integration_payment_confirmed_at' => optional($order->integration_payment_confirmed_at)?->format('d/m/Y H:i:s'),
            'integration_delivered_rate' => (float) $order->integration_delivered_rate,
            'integration_returned_rate' => (float) $order->integration_returned_rate,
            'tracking_enabled' => (bool) $order->tracking_enabled,
            'resend_requested_at' => $order->resend_requested_at?->format('d/m/Y H:i'),
            'created_at' => $order->created_at?->format('d/m/Y H:i:s'),
            'updated_at' => $order->updated_at?->format('d/m/Y H:i:s'),
            'histories' => $order->histories->map(function (OrderHistory $history) {
                return [
                    'id' => $history->id,
                    'action' => $history->action,
                    'title' => $history->title,
                    'description' => $history->description,
                    'field_changes' => $history->field_changes ?? [],
                    'private_note' => $history->private_note,
                    'actor_name' => $history->actor?->name ?? 'System',
                    'day_label' => $history->created_at?->format('d/m/Y'),
                    'time_label' => $history->created_at?->format('H:i:s'),
                    'created_at' => $history->created_at?->format('d/m/Y H:i:s'),
                ];
            })->values(),
        ];
    }

    private function buildImportSuccessMessage(array $result): string
    {
        $message = sprintf(
            '%d commande(s) importee(s) avec succes.',
            (int) ($result['created_count'] ?? 0)
        );

        $skippedCount = (int) ($result['skipped_count'] ?? 0);

        if ($skippedCount <= 0) {
            return $message;
        }

        $rows = [];
        foreach (array_slice($result['skipped'] ?? [], 0, 5) as $item) {
            $row = (string) ($item['row'] ?? '');
            if ($row !== '') {
                $rows[] = $row;
            }
        }

        $message .= sprintf(' %d ligne(s) ignoree(s)', $skippedCount);

        if ($rows !== []) {
            $message .= ' : ' . implode(', ', $rows);

            if ($skippedCount > count($rows)) {
                $message .= '...';
            }
        }

        return $message . '.';
    }
   private function localityOptions(): array
{
    return [

        'Tunis' => [
            'Bab Bhar',
            'Bab Souika',
            'Carthage',
            'Cité El Khadra',
            'Djebel Jelloud',
            'El Kabaria',
            'El Menzah',
            'El Omrane',
            'El Omrane Supérieur',
            'El Ouardia',
            'Ettahrir',
            'Ezzouhour',
            'La Goulette',
            'La Marsa',
            'Le Bardo',
            'Le Kram',
            'Médina',
            'Séjoumi',
            'Sidi El Béchir',
            'Sidi Hassine',
        ],

        'Ariana' => [
            'Ariana Ville',
            'Ettadhamen',
            'Kalaat El Andalous',
            'La Soukra',
            'Mnihla',
            'Raoued',
            'Sidi Thabet',
        ],

        'Ben Arous' => [
            'Ben Arous',
            'Bou Mhel',
            'Ezzahra',
            'Fouchana',
            'Hammam Chott',
            'Hammam Lif',
            'Mohamedia',
            'Mégrine',
            'Mornag',
            'Mourouj',
            'Radès',
        ],

        'Manouba' => [
            'Borj El Amri',
            'Denden',
            'Douar Hicher',
            'El Battan',
            'Jedaida',
            'Manouba Ville',
            'Mornaguia',
            'Oued Ellil',
            'Tebourba',
        ],

        'Nabeul' => [
            'Beni Khalled',
            'Beni Khiar',
            'Dar Chaabane',
            'El Haouaria',
            'Grombalia',
            'Hammam Ghezèze',
            'Hammamet',
            'Kélibia',
            'Korba',
            'Menzel Bouzelfa',
            'Menzel Temime',
            'Nabeul',
            'Soliman',
            'Takelsa',
        ],

        'Sousse' => [
            'Akouda',
            'Bouficha',
            'Enfidha',
            'Hammam Sousse',
            'Hergla',
            'Kalâa Kebira',
            'Kalâa Seghira',
            'Kondar',
            'Msaken',
            'Sidi Bou Ali',
            'Sidi El Hani',
            'Sousse Jawhara',
            'Sousse Médina',
            'Sousse Riadh',
            'Sousse Sidi Abdelhamid',
        ],

        'Monastir' => [
            'Bekalta',
            'Bembla',
            'Beni Hassen',
            'Jammel',
            'Ksar Hellal',
            'Ksibet El Mediouni',
            'Moknine',
            'Monastir',
            'Ouerdanine',
            'Sahline',
            'Sayada',
            'Téboulba',
            'Zéramdine',
        ],

        'Mahdia' => [
            'Bou Merdes',
            'Chebba',
            'Chorbane',
            'El Jem',
            'Hbira',
            'Ksour Essef',
            'Mahdia',
            'Melloulèche',
            'Ouled Chamekh',
            'Sidi Alouane',
        ],

        'Sfax' => [
            'Agareb',
            'Bir Ali Ben Khalifa',
            'El Amra',
            'Graïba',
            'Jebeniana',
            'Kerkennah',
            'Mahrès',
            'Menzel Chaker',
            'Sakiet Eddaier',
            'Sakiet Ezzit',
            'Sfax Medina',
            'Sfax Sud',
            'Sfax Ville',
            'Skhira',
            'Thyna',
        ],

        'Kairouan' => [
            'Bou Hajla',
            'Chebika',
            'Chrarda',
            'Haffouz',
            'Hajeb El Ayoun',
            'Kairouan Nord',
            'Kairouan Sud',
            'Nasrallah',
            'Oueslatia',
            'Sbikha',
        ],

        'Bizerte' => [
            'Bizerte Nord',
            'Bizerte Sud',
            'El Alia',
            'Ghar El Melh',
            'Joumine',
            'Mateur',
            'Menzel Bourguiba',
            'Menzel Jemil',
            'Ras Jebel',
            'Sejnane',
            'Tinja',
            'Utique',
            'Zarzouna',
        ],

        'Béja' => [
            'Amdoun',
            'Béja Nord',
            'Béja Sud',
            'Goubellat',
            'Medjez El Bab',
            'Nefza',
            'Téboursouk',
            'Testour',
            'Thibar',
        ],

        'Jendouba' => [
            'Aïn Draham',
            'Balta Bou Aouane',
            'Bou Salem',
            'Fernana',
            'Ghardimaou',
            'Jendouba',
            'Jendouba Nord',
            'Oued Meliz',
            'Tabarka',
        ],

        'Le Kef' => [
            'Dahmani',
            'Jerissa',
            'Kalaa Khasba',
            'Kalaat Senan',
            'Kef Est',
            'Kef Ouest',
            'Nebeur',
            'Sakiet Sidi Youssef',
            'Tajerouine',
        ],

        'Siliana' => [
            'Bargou',
            'Bouarada',
            'El Aroussa',
            'Gaafour',
            'Kesra',
            'Makthar',
            'Rouhia',
            'Siliana Nord',
            'Siliana Sud',
        ],

        'Kasserine' => [
            'Ezzouhour',
            'Fériana',
            'Foussana',
            'Haïdra',
            'Hassi El Ferid',
            'Jedelienne',
            'Kasserine Nord',
            'Kasserine Sud',
            'Majel Bel Abbès',
            'Sbeitla',
            'Sbiba',
            'Thala',
        ],

        'Sidi Bouzid' => [
            'Bir El Hafey',
            'Cebbala',
            'Jilma',
            'Meknassy',
            'Menzel Bouzaiane',
            'Mezzouna',
            'Ouled Haffouz',
            'Regueb',
            'Sidi Ali Ben Aoun',
            'Sidi Bouzid Est',
            'Sidi Bouzid Ouest',
        ],

        'Gabès' => [
            'El Hamma',
            'Gabès Medina',
            'Gabès Ouest',
            'Gabès Sud',
            'Ghannouch',
            'Mareth',
            'Matmata',
            'Métouia',
            'Nouvelle Matmata',
        ],

        'Médenine' => [
            'Ben Guerdane',
            'Beni Khedache',
            'Djerba Ajim',
            'Djerba Houmt Souk',
            'Djerba Midoun',
            'Médenine Nord',
            'Médenine Sud',
            'Sidi Makhlouf',
            'Zarzis',
        ],

        'Tataouine' => [
            'Bir Lahmar',
            'Dehiba',
            'Ghomrassen',
            'Remada',
            'Smar',
            'Tataouine Nord',
            'Tataouine Sud',
        ],

        'Gafsa' => [
            'Belkhir',
            'El Guettar',
            'El Ksar',
            'Gafsa Nord',
            'Gafsa Sud',
            'Mdhilla',
            'Métlaoui',
            'Redeyef',
            'Sened',
        ],

        'Tozeur' => [
            'Degache',
            'Hazoua',
            'Nefta',
            'Tameghza',
            'Tozeur',
        ],

        'Kébili' => [
            'Douz Nord',
            'Douz Sud',
            'Faouar',
            'Kébili Nord',
            'Kébili Sud',
            'Souk Lahad',
        ],

        'Zaghouan' => [
            'Bir Mcherga',
            'El Fahs',
            'Nadhour',
            'Saouaf',
            'Zaghouan',
            'Zriba',
        ],
    ];
}
}
