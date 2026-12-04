<?php

namespace App\Http\Controllers\Commercial;

use App\Http\Controllers\Controller;
use App\Models\DriverActivityLog;
use App\Models\Order;
use App\Models\PaymentOperation;
use App\Models\ReturnOperation;
use App\Models\User;
use App\Services\Drivers\ShipperService;
use App\Services\Returns\ReturnWorkflowService;
use App\Services\Settings\AppSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommercialController extends Controller
{
    public function __construct(
        private readonly ShipperService       $shippers,
        private readonly AppSettingsService    $settings,
        private readonly ReturnWorkflowService $returnWorkflow,
    ) {}

    // ─────────────────────────────────────────────────────────────────
    //  DASHBOARD
    // ─────────────────────────────────────────────────────────────────

    public function dashboard(Request $request): View
    {
        $shipperRoles = ['expediteur', 'shipper'];

        // ── Filtres date ──────────────────────────────────────────────
        $period   = $request->input('period', '');
        $dateFrom = $request->input('date_from');
        $dateTo   = $request->input('date_to');
        $search   = trim((string) $request->input('q', ''));

        // Raccourcis période
        if ($period && !$dateFrom && !$dateTo) {
            [$dateFrom, $dateTo] = match ($period) {
                'today'      => [now()->toDateString(), now()->toDateString()],
                'week'       => [now()->startOfWeek()->toDateString(), now()->toDateString()],
                'month'      => [now()->startOfMonth()->toDateString(), now()->toDateString()],
                'last_month' => [now()->subMonth()->startOfMonth()->toDateString(), now()->subMonth()->endOfMonth()->toDateString()],
                'quarter'    => [now()->subMonths(3)->toDateString(), now()->toDateString()],
                'year'       => [now()->startOfYear()->toDateString(), now()->toDateString()],
                default      => [null, null],
            };
        }

        // ── KPIs filtrés par la période choisie ───────────────────────
        $baseQ = Order::query()
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo,   fn ($q) => $q->whereDate('created_at', '<=', $dateTo));

        $totalPickup     = (clone $baseQ)->count();
        $livre           = (clone $baseQ)->where('order_status', 'Livré')->count();
        $enCoursDep      = (clone $baseQ)->whereIn('order_status', ['Au dépôt', 'En livraison'])->count();
        $enAttente       = (clone $baseQ)->where('order_status', 'En attente')->count();
        $retours         = (clone $baseQ)->whereIn('order_status', ['Retour', 'Retour dépôt', 'Retour final', 'Retour reçu'])->count();
        $caTotal         = (float) (clone $baseQ)->where('order_status', 'Livré')->sum('total');
        $tauxLivraison   = $totalPickup > 0 ? round(($livre   / $totalPickup) * 100, 1) : 0;
        $tauxRetour      = $totalPickup > 0 ? round(($retours / $totalPickup) * 100, 1) : 0;

        // Nouveaux expéditeurs ce mois-ci (toujours calendaire, pas filtré par période)
        $newShippersMonth = User::whereIn('role', $shipperRoles)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        // ── Tableau expéditeurs (tous actifs + filtre recherche) ──────
        $shipperList = User::whereIn('role', $shipperRoles)
            ->where('status', 'active')
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                  ->orWhere('email', 'like', "%$search%")
                  ->orWhere('city', 'like', "%$search%")
                  ->orWhere('phone', 'like', "%$search%");
            }))
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'city', 'status', 'last_shipper_activity_at', 'created_at',
                   'delivered_rate', 'returned_rate']);

        $shippersData = $shipperList->map(function (User $s) use ($dateFrom, $dateTo) {
            $q = Order::where('shipper_id', $s->id)
                ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
                ->when($dateTo,   fn ($q) => $q->whereDate('created_at', '<=', $dateTo));

            $total    = (clone $q)->count();
            $livre    = (clone $q)->where('order_status', 'Livré')->count();
            $enCours  = (clone $q)->whereIn('order_status', ['En attente','Au dépôt','En livraison'])->count();
            $retours  = (clone $q)->whereIn('order_status', ['Retour','Retour dépôt','Retour final','Retour reçu'])->count();
            $ca       = (float) (clone $q)->where('order_status', 'Livré')->sum('total');

            $tauxLiv  = $total > 0 ? round(($livre   / $total) * 100, 1) : 0;
            $tauxRet  = $total > 0 ? round(($retours / $total) * 100, 1) : 0;

            // Revenue Wassili sur cet expéditeur (tarification contractuelle)
            $revenueWassili = $livre * (float) ($s->delivered_rate ?? 0)
                        + $retours * (float) ($s->returned_rate ?? 0);

            return [
                'id'             => $s->id,
                'name'           => $s->name,
                'email'          => $s->email,
                'phone'          => $s->phone,
                'city'           => $s->city,
                'member_since'   => $s->created_at?->format('m/Y'),
                'total'          => $total,
                'livre'          => $livre,
                'en_cours'       => $enCours,
                'retours'        => $retours,
                'ca'             => $ca,
                'revenue_izo'    => round($revenueWassili, 2),
                'taux_livraison' => $tauxLiv,
                'taux_retour'    => $tauxRet,
                'last_activity'  => $s->last_shipper_activity_at?->diffForHumans() ?? 'Jamais',
                'is_inactive'    => !$s->last_shipper_activity_at
                                    || $s->last_shipper_activity_at->lt(now()->subDays(30)),
                'alert_retour'   => $tauxRet > 25 && $total >= 5,
            ];
        })->sortByDesc('total')->values();

        // Top 5
        $topShippers = $shippersData->take(5);

        // ── Expéditeurs inactifs (30j+) ──────────────────────────────
        $inactiveShippers = User::whereIn('role', $shipperRoles)
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('last_shipper_activity_at')
                  ->orWhere('last_shipper_activity_at', '<', now()->subDays(30));
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'last_shipper_activity_at']);

        // ── Demandes en attente ───────────────────────────────────────
        $pendingRequests = User::whereIn('role', $shipperRoles)
            ->where('status', 'pending')
            ->count();

        // ── Alertes commerciales ──────────────────────────────────────
        $alertes = [];
        if ($pendingRequests > 0) {
            $alertes[] = ['type' => 'pending', 'count' => $pendingRequests,
                'msg' => "$pendingRequests demande(s) en attente",
                'url' => route('commercial.requests'), 'color' => '#dc2626'];
        }
        $highReturn = $shippersData->filter(fn ($s) => $s['alert_retour'])->count();
        if ($highReturn > 0) {
            $alertes[] = ['type' => 'retour', 'count' => $highReturn,
                'msg' => "$highReturn expéditeur(s) avec taux retour > 25%",
                'url' => route('commercial.shippers'), 'color' => '#d97706'];
        }
        if ($inactiveShippers->count() > 0) {
            $alertes[] = ['type' => 'inactive', 'count' => $inactiveShippers->count(),
                'msg' => "{$inactiveShippers->count()} expéditeur(s) inactif(s) 30j+",
                'url' => route('commercial.shippers'), 'color' => '#6366f1'];
        }

        // ── Évolution pick-up : 8 dernières semaines ─────────────────
        $weeklyLabels = [];
        $weeklyCounts = [];
        for ($i = 7; $i >= 0; $i--) {
            $ws = now()->subWeeks($i)->startOfWeek();
            $we = now()->subWeeks($i)->endOfWeek();
            $weeklyLabels[] = 'S'.$ws->weekOfYear.' '.$ws->format('d/m');
            $weeklyCounts[] = Order::whereBetween('created_at', [$ws, $we])->count();
        }

        return view('commercial.dashboard', [
            'appSettings'      => $this->settings->all(),
            // KPIs filtrés
            'totalPickup'      => $totalPickup,
            'livre'            => $livre,
            'enCoursDep'       => $enCoursDep,
            'enAttente'        => $enAttente,
            'retours'          => $retours,
            'caTotal'          => $caTotal,
            'tauxLivraison'    => $tauxLivraison,
            'tauxRetour'       => $tauxRetour,
            'newShippersMonth' => $newShippersMonth,
            // Tableau
            'shippersData'     => $shippersData,
            'topShippers'      => $topShippers,
            'inactiveShippers' => $inactiveShippers,
            'pendingRequests'  => $pendingRequests,
            'alertes'          => $alertes,
            // Chart
            'weeklyLabels'     => $weeklyLabels,
            'weeklyCounts'     => $weeklyCounts,
            // Filtres actifs
            'filters'          => [
                'date_from' => $dateFrom,
                'date_to'   => $dateTo,
                'period'    => $period,
                'q'         => $search,
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────
    //  CRÉER EXPÉDITEUR (portail commercial)
    // ─────────────────────────────────────────────────────────────────

    public function createShipper(): View
    {
        $pageData = $this->shippers->createPageData();

        return view('commercial.shippers.create', [
            'appSettings'     => $this->settings->all(),
            'cityOptions'     => ShipperService::cityOptions(),
            'availableDepots' => $pageData['availableDepots'],
        ]);
    }

    public function storeShipper(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'email'          => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone'          => ['nullable', 'string', 'max:50'],
            'address'        => ['required', 'string', 'max:1000'],
            'city'           => ['required', 'string', 'max:120', Rule::in(ShipperService::cityOptions())],
            'cin'            => ['nullable', 'regex:/^\d{' . ShipperService::CIN_LENGTH . '}$/'],
            'vat_number'     => ['nullable', 'regex:/^\d{' . ShipperService::VAT_LENGTH . '}$/', 'unique:users,vat_number'],
            'rib_number'     => ['nullable', 'regex:/^\d{' . ShipperService::RIB_LENGTH . '}$/'],
            'status'         => ['required', 'in:active,inactive,pending'],
            'delivered_rate' => ['required', 'numeric', 'min:0'],
            'returned_rate'  => ['required', 'numeric', 'min:0'],
            'tax_rate'       => ['required', 'numeric', 'min:0', 'max:100'],
            'shipper_payment_type'      => ['required', Rule::in(['virement', 'especes', 'cheque'])],
            'shipper_payment_frequency' => ['required', Rule::in(['daily', 'twice_weekly', 'weekly'])],
            'password'       => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // Defaults pour les champs avancés non exposés dans le formulaire commercial
        $data = array_merge([
            'shipper_extra_fee'          => 0,
            'governorate_delivery_rates' => [],
            'governorate_return_rates'   => [],
        ], $validated);

        $shipper = $this->shippers->create($data);

        return redirect()
            ->route('commercial.shippers.show', $shipper)
            ->with('success', 'Compte expéditeur « ' . $shipper->name . ' » créé avec succès.');
    }

    // ─────────────────────────────────────────────────────────────────
    //  LISTE EXPÉDITEURS
    // ─────────────────────────────────────────────────────────────────

    public function shippers(Request $request): View
    {
        $search   = trim((string) $request->string('search'));
        $status   = $request->input('status', 'active');
        $dateFrom = $request->input('date_from');
        $dateTo   = $request->input('date_to');

        $query = User::whereIn('role', ['expediteur', 'shipper'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                  ->orWhere('email', 'like', "%$search%")
                  ->orWhere('phone', 'like', "%$search%")
                  ->orWhere('city', 'like', "%$search%");
            }))
            ->orderBy('name');

        $shippers = $query->paginate(20)->withQueryString();

        $stats = [
            'total'     => User::whereIn('role', ['expediteur','shipper'])->count(),
            'active'    => User::whereIn('role', ['expediteur','shipper'])->where('status','active')->count(),
            'pending'   => User::whereIn('role', ['expediteur','shipper'])->where('status','pending')->count(),
            'inactive'  => User::whereIn('role', ['expediteur','shipper'])->where('status','inactive')->count(),
            'suspended' => User::whereIn('role', ['expediteur','shipper'])->where('status','suspended')->count(),
        ];

        return view('commercial.shippers', [
            'appSettings' => $this->settings->all(),
            'shippers'    => $shippers,
            'stats'       => $stats,
            'filters'     => compact('search', 'status', 'dateFrom', 'dateTo'),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────
    //  DÉTAIL EXPÉDITEUR
    // ─────────────────────────────────────────────────────────────────

    public function showShipper(Request $request, User $shipper): View
    {
        abort_unless(in_array($shipper->role, ['expediteur', 'shipper'], true), 404);

        // Log l'accès
        DriverActivityLog::create([
            'driver_id'   => $shipper->id,
            'actor_id'    => $request->user()->id,
            'type'        => 'commercial_view',
            'title'       => 'Consultation commercial',
            'description' => 'Vue du profil expéditeur par le commercial ' . $request->user()->name,
            'context'     => ['ip' => $request->ip(), 'portal' => 'commercial'],
        ]);

        $data = $this->shippers->detailData($shipper, 'admin');

        return view('commercial.shipper-detail', array_merge($data, [
            'appSettings' => $this->settings->all(),
            'shipper'     => $shipper,
        ]));
    }

    // ─────────────────────────────────────────────────────────────────
    //  DEMANDES EN ATTENTE
    // ─────────────────────────────────────────────────────────────────

    public function requests(): View
    {
        $pending = User::whereIn('role', ['expediteur', 'shipper'])
            ->where('status', 'pending')
            ->orderByDesc('created_at')
            ->get();

        return view('commercial.requests', [
            'appSettings' => $this->settings->all(),
            'pending'     => $pending,
        ]);
    }

    public function acceptRequest(Request $request, User $shipper): RedirectResponse
    {
        abort_unless(in_array($shipper->role, ['expediteur', 'shipper'], true), 404);
        abort_unless($shipper->status === 'pending', 422, 'Ce compte n\'est pas en attente.');

        $validated = $request->validate([
            'delivered_rate' => ['required', 'numeric', 'min:0'],
            'returned_rate'  => ['required', 'numeric', 'min:0'],
            'tax_rate'       => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes'          => ['nullable', 'string', 'max:1000'],
        ]);

        $shipper->forceFill([
            'status'         => 'active',
            'activated_at'   => now(),
            'delivered_rate' => $validated['delivered_rate'],
            'returned_rate'  => $validated['returned_rate'],
            'tax_rate'       => $validated['tax_rate'] ?? 0,
            'notes'          => $validated['notes'] ?? null,
            'shipper_payment_type'      => 'virement',
            'shipper_payment_frequency' => 'weekly',
        ])->save();

        DriverActivityLog::create([
            'driver_id'   => $shipper->id,
            'actor_id'    => $request->user()->id,
            'type'        => 'commercial_accept',
            'title'       => 'Demande acceptée',
            'description' => 'Compte expéditeur activé par ' . $request->user()->name,
            'context'     => ['delivered_rate' => $validated['delivered_rate'], 'returned_rate' => $validated['returned_rate']],
        ]);

        return redirect()->route('commercial.requests')
            ->with('success', "Compte de {$shipper->name} activé avec succès.");
    }

    public function rejectRequest(Request $request, User $shipper): RedirectResponse
    {
        abort_unless(in_array($shipper->role, ['expediteur', 'shipper'], true), 404);
        abort_unless($shipper->status === 'pending', 422);

        $name = $shipper->name;

        DriverActivityLog::create([
            'driver_id'   => $shipper->id,
            'actor_id'    => $request->user()->id,
            'type'        => 'commercial_reject',
            'title'       => 'Demande refusée',
            'description' => 'Compte refusé et supprimé par ' . $request->user()->name,
            'context'     => [],
        ]);

        $shipper->delete();

        return redirect()->route('commercial.requests')
            ->with('success', "Demande de {$name} refusée et supprimée.");
    }

    // ─────────────────────────────────────────────────────────────────
    //  MODIFIER EXPÉDITEUR (portail commercial)
    // ─────────────────────────────────────────────────────────────────

    public function editShipper(User $shipper): View
    {
        abort_unless(in_array($shipper->role, ['expediteur', 'shipper'], true), 404);

        $pageData = $this->shippers->editPageData($shipper);

        return view('commercial.shippers.edit', [
            'appSettings'     => $this->settings->all(),
            'shipper'         => $shipper,
            'cityOptions'     => ShipperService::cityOptions(),
            'availableDepots' => $pageData['availableDepots'],
        ]);
    }

    public function updateShipper(Request $request, User $shipper): RedirectResponse
    {
        abort_unless(in_array($shipper->role, ['expediteur', 'shipper'], true), 404);

        $validated = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'email'          => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($shipper->id)],
            'phone'          => ['nullable', 'string', 'max:50'],
            'address'        => ['required', 'string', 'max:1000'],
            'city'           => ['required', 'string', 'max:120', Rule::in(ShipperService::cityOptions())],
            'cin'            => ['nullable', 'regex:/^\d{' . ShipperService::CIN_LENGTH . '}$/'],
            'vat_number'     => ['nullable', 'regex:/^\d{' . ShipperService::VAT_LENGTH . '}$/', Rule::unique('users', 'vat_number')->ignore($shipper->id)],
            'rib_number'     => ['nullable', 'regex:/^\d{' . ShipperService::RIB_LENGTH . '}$/'],
            'status'         => ['required', 'in:active,inactive,pending,suspended'],
            'delivered_rate' => ['required', 'numeric', 'min:0'],
            'returned_rate'  => ['required', 'numeric', 'min:0'],
            'tax_rate'       => ['required', 'numeric', 'min:0', 'max:100'],
            'shipper_payment_type'      => ['required', Rule::in(['virement', 'especes', 'cheque'])],
            'shipper_payment_frequency' => ['required', Rule::in(['daily', 'twice_weekly', 'weekly'])],
            'password'       => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $data = array_merge([
            'shipper_extra_fee'          => $shipper->shipper_extra_fee ?? 0,
            'governorate_delivery_rates' => $shipper->governorate_delivery_rates ?? [],
            'governorate_return_rates'   => $shipper->governorate_return_rates ?? [],
        ], $validated);

        $this->shippers->update($shipper, $data);

        return redirect()
            ->route('commercial.shippers.show', $shipper)
            ->with('success', 'Compte de « ' . $shipper->name . ' » mis à jour avec succès.');
    }

    // ─────────────────────────────────────────────────────────────────
    //  COLIS / COMMANDES (portail commercial)
    // ─────────────────────────────────────────────────────────────────

    public function orders(Request $request): View
    {
        $statusFilter = $request->input('status', 'all');
        $search       = trim((string) $request->input('q', ''));
        $dateFrom     = $request->input('date_from');
        $dateTo       = $request->input('date_to');
        $shipperId    = $request->input('shipper_id');

        $statusGroups = [
            'pending'   => ['En attente'],
            'depot'     => ['Au dépôt'],
            'delivery'  => ['En livraison'],
            'delivered' => ['Livré'],
            'returns'   => ['Retour', 'Retour dépôt', 'Retour final', 'Retour reçu', 'Retourné'],
            'verify'    => ['À vérifier'],
        ];

        $ordersQuery = Order::query()
            ->with(['shipper:id,name,email,phone'])
            ->when($statusFilter !== 'all' && isset($statusGroups[$statusFilter]),
                fn ($q) => $q->whereIn('order_status', $statusGroups[$statusFilter]))
            ->when($shipperId, fn ($q) => $q->where('shipper_id', $shipperId))
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo,   fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('client_name', 'like', "%$search%")
                  ->orWhere('phone', 'like', "%$search%")
                  ->orWhere('external_barcode', 'like', "%$search%")
                  ->orWhereHas('shipper', fn ($s) => $s->where('name', 'like', "%$search%"));
            }))
            ->latest('created_at');

        $orders = $ordersQuery->paginate(30)->withQueryString();

        // Grouped stats per status
        $statusCounts = Order::query()
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo,   fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->selectRaw('order_status, COUNT(*) as cnt')
            ->groupBy('order_status')
            ->pluck('cnt', 'order_status')
            ->toArray();

        $shippers = User::whereIn('role', ['expediteur', 'shipper'])
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('commercial.orders', [
            'appSettings'  => $this->settings->all(),
            'orders'       => $orders,
            'statusCounts' => $statusCounts,
            'shippers'     => $shippers,
            'filters'      => compact('statusFilter', 'search', 'dateFrom', 'dateTo', 'shipperId'),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────
    //  PAIEMENTS (portail commercial)
    // ─────────────────────────────────────────────────────────────────

    public function payments(Request $request): View
    {
        $search    = trim((string) $request->input('q', ''));
        $status    = $request->input('status', 'all');
        $shipperId = $request->input('shipper_id');
        $dateFrom  = $request->input('date_from');
        $dateTo    = $request->input('date_to');

        $query = PaymentOperation::query()
            ->with(['shipper:id,name,email,phone', 'openedBy:id,name', 'closedBy:id,name'])
            ->withCount('orders')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($shipperId, fn ($q) => $q->where('shipper_id', $shipperId))
            ->when($dateFrom, fn ($q) => $q->whereDate('opened_at', '>=', $dateFrom))
            ->when($dateTo,   fn ($q) => $q->whereDate('opened_at', '<=', $dateTo))
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('shipper_name', 'like', "%$search%")
                  ->orWhereHas('shipper', fn ($s) => $s->where('name', 'like', "%$search%"));
            }))
            ->latest('opened_at')
            ->latest('id');

        $stats = [
            'total'    => PaymentOperation::count(),
            'open'     => PaymentOperation::where('status', 'open')->count(),
            'closed'   => PaymentOperation::where('status', 'closed')->count(),
            'total_dt' => (float) PaymentOperation::sum('shipper_payment'),
            'open_dt'  => (float) PaymentOperation::where('status', 'open')->sum('shipper_payment'),
        ];

        $shippers = User::whereIn('role', ['expediteur', 'shipper'])
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('commercial.payments', [
            'appSettings' => $this->settings->all(),
            'operations'  => $query->paginate(20)->withQueryString(),
            'stats'       => $stats,
            'shippers'    => $shippers,
            'filters'     => compact('search', 'status', 'shipperId', 'dateFrom', 'dateTo'),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────
    //  RETOURS (portail commercial)
    // ─────────────────────────────────────────────────────────────────

    public function returns(Request $request): View
    {
        $search    = trim((string) $request->input('q', ''));
        $status    = $request->input('status', 'all');
        $shipperId = $request->input('shipper_id');
        $dateFrom  = $request->input('date_from');
        $dateTo    = $request->input('date_to');

        $query = ReturnOperation::query()
            ->with([
                'shipper:id,name,phone',
                'openedBy:id,name',
                'closedBy:id,name',
                'receivedBy:id,name',
            ])
            ->withCount('orders')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($shipperId, fn ($q) => $q->where('shipper_id', $shipperId))
            ->when($dateFrom, fn ($q) => $q->whereDate('opened_at', '>=', $dateFrom))
            ->when($dateTo,   fn ($q) => $q->whereDate('opened_at', '<=', $dateTo))
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('shipper_name', 'like', "%$search%")
                  ->orWhereHas('shipper', fn ($s) => $s->where('name', 'like', "%$search%"));
            }))
            ->latest('opened_at')
            ->latest('id');

        $stats = [
            'total'    => ReturnOperation::count(),
            'open'     => ReturnOperation::where('status', 'open')->count(),
            'closed'   => ReturnOperation::where('status', 'closed')->count(),
            'received' => ReturnOperation::where('status', 'received')->count(),
        ];

        $shippers = User::whereIn('role', ['expediteur', 'shipper'])
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('commercial.returns', [
            'appSettings' => $this->settings->all(),
            'operations'  => $query->paginate(20)->withQueryString(),
            'stats'       => $stats,
            'shippers'    => $shippers,
            'filters'     => compact('search', 'status', 'shipperId', 'dateFrom', 'dateTo'),
        ]);
    }

    public function receiveReturn(ReturnOperation $returnOperation): RedirectResponse
    {
        try {
            $this->returnWorkflow->receive($returnOperation);
        } catch (\RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Retour #RET-' . str_pad($returnOperation->id, 4, '0', STR_PAD_LEFT) . ' marqué comme reçu.');
    }

    // ─────────────────────────────────────────────────────────────────
    //  HISTORIQUE DES ACCÈS
    // ─────────────────────────────────────────────────────────────────

    public function sessions(Request $request): View
    {
        $search   = trim((string) $request->string('search'));
        $type     = $request->input('type');
        $dateFrom = $request->input('date_from');
        $dateTo   = $request->input('date_to');

        $logsQuery = DriverActivityLog::query()
            ->with([
                'driver:id,name,email,role',
                'actor:id,name,role',
            ])
            ->whereIn('type', ['shipper_view','shipper_edit_view','commercial_view','commercial_accept','commercial_reject'])
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo,   fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('driver', fn ($d) => $d->where('name', 'like', "%$search%")
                    ->orWhere('email', 'like', "%$search%"))
                  ->orWhereHas('actor', fn ($a) => $a->where('name', 'like', "%$search%"));
            })
            ->orderByDesc('created_at');

        $logs = $logsQuery->paginate(30)->withQueryString();

        return view('commercial.sessions', [
            'appSettings' => $this->settings->all(),
            'logs'        => $logs,
            'filters'     => compact('search', 'type', 'dateFrom', 'dateTo'),
        ]);
    }
}
