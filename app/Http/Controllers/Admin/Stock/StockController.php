<?php

namespace App\Http\Controllers\Admin\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\ConfirmStockRequest;
use App\Http\Requests\Stock\ScanStockRequest;
use App\Http\Requests\Stock\UpdateDepotRequest;
use App\Http\Requests\Stock\UpdateStockRuleRequest;
use App\Models\Depot;
use App\Models\Order;
use App\Models\OrderHistory;
use App\Models\StockRule;
use App\Services\Depots\DepotService;
use App\Services\Stock\StockWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class StockController extends Controller
{
    public function __construct(
        private readonly StockWorkflowService $stockWorkflow,
        private readonly DepotService $depots
    )
    {
    }

    public function index(): View
    {
        $rule = $this->stockWorkflow->stockRule();
        $this->ensureCanView($rule);

        $orders = $this->stockWorkflow->validSessionOrders($rule);
        $depots = $this->stockWorkflow->depots();
        $activeDepots = $depots->where('status', 'active')->values();
        $selectedDepot = $this->stockWorkflow->resolveSelectedDepot($activeDepots);

        $summary = [
            'scanned' => $orders->count(),
            'total' => $orders->sum('total'),
            'packages' => $orders->sum('package_count'),
        ];

        return view('admin.stock.index', [
            'orders' => $orders,
            'summary' => $summary,
            'rule' => $rule,
            'depots' => $depots,
            'activeDepots' => $activeDepots,
            'selectedDepot' => $selectedDepot,
            'roleOptions' => $this->stockWorkflow->roleOptions(),
            'iconOptions' => $this->stockWorkflow->iconOptions(),
            'statusOptions' => ['En attente', 'Au dépôt', 'En livraison', 'Livré', 'Retour', 'Retour dépôt', 'Retour final', 'Retour reçu'],
        ]);
    }

    public function scan(ScanStockRequest $request): RedirectResponse
    {
        $rule = $this->stockWorkflow->stockRule();
        $this->ensureCanExecute($rule);

        try {
            $this->stockWorkflow->scan($request->validated());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Commande ajoutee a la file depot.');
    }

    public function confirm(ConfirmStockRequest $request): RedirectResponse
    {
        $rule = $this->stockWorkflow->stockRule();
        $this->ensureCanExecute($rule);

        try {
            $this->stockWorkflow->confirm($request->validated());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Commandes ajoutees au depot avec succes.');
    }

    public function updateRule(UpdateStockRuleRequest $request): RedirectResponse
    {
        $rule = $this->stockWorkflow->stockRule();
        $this->ensureCanManage();

        $this->stockWorkflow->updateRule($rule, $request->validated());

        return back()->with('success', 'Regle d ajout stock mise a jour.');
    }

    public function updateDepot(UpdateDepotRequest $request, Depot $depot): RedirectResponse
    {
        $this->ensureCanManage();
        $this->depots->update($depot, $request->validated());

        return back()->with('success', 'Depot mis a jour.');
    }

    public function storeDepot(UpdateDepotRequest $request): RedirectResponse
    {
        $this->ensureCanManage();
        $this->depots->create($request->validated());

        return back()->with('success', 'Depot ajoute avec succes.');
    }

    public function destroyDepot(Depot $depot): RedirectResponse
    {
        $this->ensureCanManage();

        try {
            $this->depots->delete($depot);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Depot supprime avec succes.');
    }

    private function stockRule(): StockRule
    {
        return StockRule::query()->firstOrCreate(
            ['key' => 'add-to-stock'],
            [
                'name' => 'Ajout au Stock',
                'icon' => 'Package Plus',
                'is_active' => true,
                'view_roles' => ['admin', 'agent_stock', 'chef_stock'],
                'execute_roles' => ['admin', 'agent_stock', 'chef_stock'],
                'allowed_statuses' => ['En attente'],
                'requires_depot' => true,
                'target_status' => 'Au dépôt',
            ]
        );
    }

    private function depots(): Collection
    {
        return Depot::query()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
    }

    private function resolveSelectedDepot(Collection $activeDepots): ?Depot
    {
        $selectedDepotId = (int) session('stock_selected_depot_id', 0);

        $selectedDepot = $activeDepots->firstWhere('id', $selectedDepotId);

        if ($selectedDepot) {
            return $selectedDepot;
        }

        $selectedDepot = $activeDepots->firstWhere('is_default', true) ?? $activeDepots->first();

        if ($selectedDepot) {
            session(['stock_selected_depot_id' => $selectedDepot->id]);
        }

        return $selectedDepot;
    }

    private function rememberSelectedDepot(int $depotId): ?Depot
    {
        if ($depotId <= 0) {
            return null;
        }

        $depot = Depot::query()->find($depotId);

        if ($depot) {
            session(['stock_selected_depot_id' => $depot->id]);
        }

        return $depot;
    }

    private function validSessionOrders(StockRule $rule): Collection
    {
        $orders = collect(session('stock_orders', []));

        if ($orders->isEmpty()) {
            return $orders;
        }

        $freshOrders = Order::query()
            ->whereIn('id', $orders->pluck('id')->filter()->all())
            ->get()
            ->filter(fn (Order $order) => $this->isEligibleForStock($order, $rule))
            ->map(function (Order $order) use ($orders) {
                $existing = $orders->firstWhere('id', $order->id);

                return $this->mapOrderForSession($order, (string) ($existing['scanned_value'] ?? ''));
            })
            ->values();

        if ($freshOrders->count() !== $orders->count()) {
            session(['stock_orders' => $freshOrders->toArray()]);
        }

        return $freshOrders;
    }

    private function mapOrderForSession(Order $order, string $scannedValue = ''): array
    {
        return [
            'id' => $order->id,
            'client_name' => $order->client_name,
            'phone' => $order->phone,
            'city' => $order->city,
            'total' => $order->total,
            'package_count' => $order->package_count,
            'external_barcode' => $order->external_barcode,
            'integration_barcode' => $order->integration_barcode,
            'order_status' => $order->order_status,
            'scanned_value' => $scannedValue !== '' ? $scannedValue : ($order->external_barcode ?: ($order->integration_barcode ?: (string) $order->id)),
        ];
    }

    private function isEligibleForStock(Order $order, StockRule $rule): bool
    {
        return in_array($order->order_status, $rule->allowed_statuses ?? ['En attente'], true);
    }

    private function findOrderFromScan(string $scanValue): ?Order
    {
        $candidates = $this->extractScanCandidates($scanValue);

        foreach ($candidates as $candidate) {
            $query = Order::query()
                ->where('external_barcode', $candidate)
                ->orWhere('integration_barcode', $candidate);

            if (is_numeric($candidate)) {
                $query->orWhere('id', (int) $candidate);
            }

            $order = $query->first();

            if ($order) {
                return $order;
            }
        }

        return null;
    }

    private function extractScanCandidates(string $scanValue): Collection
    {
        $base = trim($scanValue);

        return collect([
            $base,
            preg_replace('/\s+/', '', $base),
        ])
            ->merge(preg_split('/[\s\r\n\t,;|]+/', $base) ?: [])
            ->merge($this->extractPatternMatches($base, '/[A-Za-z0-9_-]{6,}/'))
            ->merge($this->extractPatternMatches($base, '/\d{4,}/'))
            ->filter(fn ($value) => is_string($value) && trim($value) !== '')
            ->map(fn ($value) => trim((string) $value))
            ->unique()
            ->values();
    }

    private function extractPatternMatches(string $value, string $pattern): array
    {
        preg_match_all($pattern, $value, $matches);

        return $matches[0] ?? [];
    }

    private function ensureCanView(StockRule $rule): void
    {
        abort_unless($rule->allowsRole(auth()->user()?->role, 'view') || $this->isAdmin(), 403);
    }

    private function ensureCanExecute(StockRule $rule): void
    {
        abort_unless($rule->allowsRole(auth()->user()?->role, 'execute') || $this->isAdmin(), 403);

        if (!$rule->is_active) {
            abort(403, 'Cette regle stock est inactive.');
        }
    }

    private function ensureCanManage(): void
    {
        abort_unless($this->isAdmin(), 403);
    }

    private function isAdmin(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    private function roleOptions(): array
    {
        return [
            ['value' => 'admin', 'label' => 'Admin', 'color' => '#e11d48'],
            ['value' => 'agent_stock', 'label' => 'Agent de Stock', 'color' => '#7c3aed'],
            ['value' => 'chef_stock', 'label' => 'Chef de Stock', 'color' => '#4c1d95'],
            ['value' => 'livreur', 'label' => 'Livreur', 'color' => '#16a34a'],
            ['value' => 'livreur_prive', 'label' => 'Livreur Privé', 'color' => '#14b8a6'],
            ['value' => 'financier', 'label' => 'Financier', 'color' => '#f97316'],
            ['value' => 'service_client', 'label' => 'Service Client', 'color' => '#f59e0b'],
            ['value' => 'expediteur', 'label' => 'Expéditeur', 'color' => '#ea580c'],
        ];
    }

    private function iconOptions(): array
    {
        return [
            'Package Plus',
            'Package',
            'Truck',
            'Boxes',
            'Clipboard List',
            'Scan',
            'Container',
            'Archive',
            'Settings',
            'Refresh',
            'Barcode',
        ];
    }

    private function stockStatusOptions(): array
    {
        return [
            'En attente',
            'Au dépôt',
            'En livraison',
            'Livré',
            'Retour',
            'Retour dépôt',
            'Retour final',
            'Retour reçu',
        ];
    }

    public function inventory(\Illuminate\Http\Request $request): View
    {
        $user = $request->user();
        $depot = \App\Models\Depot::query()
            ->where('responsible_user_id', $user->id)
            ->orWhereHas('drivers', fn ($q) => $q->where('users.id', $user->id))
            ->first();

        $search = trim((string) ($request->input('q', '')));
        $statusFilter = trim((string) ($request->input('inv_status', '')));

        $query = Order::query()->whereNotNull('inventory_status');
        if ($statusFilter !== '') {
            $query->where('inventory_status', $statusFilter);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('client_name', 'like', "%$search%")
                  ->orWhere('external_barcode', 'like', "%$search%")
                  ->orWhere(DB::raw('CAST(id AS TEXT)'), 'like', "%$search%");
            });
        }

        $anomalies = $query->latest('inventory_updated_at')->paginate(15)->withQueryString();

        $layoutName = in_array((string) $user->role, ['chef_stock']) ? 'layouts.depot' : 'layouts.admin';

        return view('admin.stock.inventory', [
            'anomalies' => $anomalies,
            'selectedDepot' => $depot,
            'layoutName' => $layoutName,
            'filters' => ['q' => $search, 'inv_status' => $statusFilter],
            'inventoryStatusOptions' => ['reste_expedier', 'perdu', 'endommage', 'investigation', 'autre'],
            'appSettings' => app(\App\Services\Settings\AppSettingsService::class)->all(),
        ]);
    }

    public function inventoryUpdate(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'inventory_status' => ['required', 'string', 'in:reste_expedier,perdu,endommage,investigation,autre,resolu'],
            'inventory_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $order = Order::findOrFail((int) $validated['order_id']);
        $order->forceFill([
            'inventory_status' => $validated['inventory_status'] === 'resolu' ? null : $validated['inventory_status'],
            'inventory_notes' => $validated['inventory_notes'] ?? null,
            'inventory_updated_at' => now(),
            'inventory_updated_by' => $request->user()->id,
        ])->save();

        OrderHistory::query()->create([
            'order_id' => $order->id,
            'actor_id' => $request->user()->id,
            'action' => 'inventory_status_updated',
            'title' => 'Statut inventaire mis a jour',
            'description' => 'Statut anomalie: ' . ($validated['inventory_status']) . '. ' . ($validated['inventory_notes'] ?? ''),
        ]);

        return back()->with('success', 'Statut inventaire mis a jour.');
    }

    public function inventoryScan(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'scanned_value' => ['required', 'string', 'max:255'],
            'inventory_status' => ['required', 'string', 'in:reste_expedier,perdu,endommage,investigation,autre'],
            'inventory_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $value = trim($validated['scanned_value']);
        $order = null;

        if (ctype_digit($value)) {
            $order = Order::find((int) $value);
        }

        if (!$order) {
            $order = Order::where('external_barcode', $value)
                ->orWhere('integration_barcode', $value)
                ->first();
        }

        if (!$order) {
            return back()->with('error', 'Colis introuvable pour ce code: ' . $value);
        }

        $order->forceFill([
            'inventory_status' => $validated['inventory_status'],
            'inventory_notes' => $validated['inventory_notes'] ?? null,
            'inventory_updated_at' => now(),
            'inventory_updated_by' => $request->user()->id,
        ])->save();

        $statusLabels = [
            'reste_expedier' => 'Reste à expédier (camion plein)',
            'perdu'          => 'Perdu',
            'endommage'      => 'Endommagé',
            'investigation'  => 'En investigation',
            'autre'          => 'Autre anomalie',
        ];
        $statusLabel = $statusLabels[$validated['inventory_status']] ?? $validated['inventory_status'];

        OrderHistory::query()->create([
            'order_id'    => $order->id,
            'actor_id'    => $request->user()->id,
            'action'      => 'inventory_scan',
            'title'       => 'Scan inventaire — ' . $statusLabel,
            'description' => trim($statusLabel . ($validated['inventory_notes'] ? ' · ' . $validated['inventory_notes'] : '')),
        ]);

        return back()->with('success', "Colis #CMD-" . str_pad($order->id, 4, '0', STR_PAD_LEFT) . " enregistré : {$statusLabel}.");
    }

    public function acceptParcel(\Illuminate\Http\Request $request): View
    {
        $user = $request->user();
        $depot = \App\Models\Depot::query()
            ->where('responsible_user_id', $user->id)
            ->orWhereHas('drivers', fn ($q) => $q->where('users.id', $user->id))
            ->first();

        $shippers = \App\Models\User::query()
            ->whereIn('role', ['expediteur', 'shipper'])
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'city']);

        $cities = [
            'Tunis','Ariana','Ben Arous','Manouba','Nabeul','Zaghouan','Bizerte',
            'Beja','Jendouba','Le Kef','Siliana','Sousse','Monastir','Mahdia',
            'Sfax','Kairouan','Kasserine','Sidi Bouzid','Gabes','Medenine','Tataouine',
            'Gafsa','Tozeur','Kebili','La Marsa',
        ];

        $layoutName = (string) $user->role === 'chef_stock' ? 'layouts.depot' : 'layouts.admin';

        return view('admin.stock.accept-parcel', [
            'selectedDepot' => $depot,
            'layoutName' => $layoutName,
            'shippers' => $shippers,
            'cities' => $cities,
            'appSettings' => app(\App\Services\Settings\AppSettingsService::class)->all(),
        ]);
    }

    public function acceptParcelStore(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'client_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:500'],
            'total' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string', 'in:cash,check,transfer'],
            'shipper_id' => ['nullable', 'integer', 'exists:users,id'],
            'content' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
            'package_count' => ['nullable', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        $depot = \App\Models\Depot::query()
            ->where('responsible_user_id', $user->id)
            ->orWhereHas('drivers', fn ($q) => $q->where('users.id', $user->id))
            ->first();

        // Un colis passager (is_walk_in) est toujours financièrement indépendant
        // des opérations expéditeur, même si un shipper_id est renseigné.
        $order = Order::query()->create([
            'client_name'    => $validated['client_name'],
            'phone'          => $validated['phone'],
            'city'           => $validated['city'],
            'address'        => $validated['address'],
            'total'          => $validated['total'],
            'payment_method' => $validated['payment_method'],
            'payment_status' => 'Non payé',
            'order_status'   => 'Au dépôt',
            'shipper_id'     => $validated['shipper_id'] ?? null,
            'is_walk_in'     => true,   // TOUJOURS vrai pour colis guichet
            'content'        => $validated['content'] ?? null,
            'notes'          => $validated['notes'] ?? null,
            'package_count'  => $validated['package_count'] ?? 1,
            'current_depot'  => $depot?->displayLabel() ?? 'Depot',
            'sender'         => $user->name,
        ]);

        OrderHistory::query()->create([
            'order_id' => $order->id,
            'actor_id' => $user->id,
            'action' => 'accepted_at_counter',
            'title' => 'Colis accepte au guichet',
            'description' => "Colis depose physiquement au depot {$depot?->name} par un client.",
        ]);

        return back()->with('success', "Colis #CMD-" . str_pad($order->id, 4, '0', STR_PAD_LEFT) . " cree et enregistre au depot.");
    }
}


