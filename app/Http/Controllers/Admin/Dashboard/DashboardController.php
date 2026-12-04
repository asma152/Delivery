<?php

namespace App\Http\Controllers\Admin\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\IzoNetworkPost;
use App\Models\Order;
use App\Models\TransferManifest;
use App\Services\Cash\DepotCashRegisterService;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboard,
        private readonly DepotCashRegisterService $cashRegisters
    ) {
    }

    public function depotDashboard(Request $request): View
    {
        $user = $request->user();
        $role = (string) ($user?->role ?? '');
        $isAdmin = $role === 'admin';

        $depot = $this->cashRegisters->resolveDepotForUser($user, true);

        $depotId = $depot?->id;
        $depotLabels = $depot
            ? collect([$depot->displayLabel(), $depot->name])
                ->filter(fn (?string $label) => filled($label))
                ->unique()
                ->values()
                ->all()
            : [];

        $orders = Order::query();
        if (!$isAdmin && $depotLabels !== []) {
            $orders->whereIn('current_depot', $depotLabels);
        }

        $manifests = TransferManifest::query()
            ->when(
                !$isAdmin && $depotId,
                fn ($q) => $q->where(function ($scope) use ($depotId) {
                    $scope->where('origin_depot_id', $depotId)
                        ->orWhere('destination_depot_id', $depotId);
                })
            );

        $stats = [
            'total_pickups' => (clone $orders)->count(),
            'delivered' => (clone $orders)->where('order_status', 'Livré')->count(),
            'at_depot' => (clone $orders)->where('order_status', 'Au dépôt')->count(),
            'in_transit' => (clone $orders)->whereIn('order_status', ['Inter-dépôt', 'Inter-retour'])->count(),
            'returns' => (clone $orders)->whereIn('order_status', ['Retour dépôt', 'Retour final', 'Retour reçu'])->count(),
            'pending' => (clone $orders)->where('order_status', 'En attente')->count(),
            'in_delivery' => (clone $orders)->where('order_status', 'En livraison')->count(),
            'anomalies' => (clone $orders)->whereNotNull('inventory_status')->count(),
            'manifests_active' => (clone $manifests)->whereIn('status', ['planned', 'in_scan', 'in_transit'])->count(),
            'manifests_closed_today' => (clone $manifests)->where('status', 'closed')->whereDate('updated_at', today())->count(),
        ];

        $layoutName = in_array($role, ['chef_stock', 'admin'], true) ? 'layouts.depot' : 'layouts.magasinier';

        // Caisse du jour — lue depuis la base (ne crée pas si inexistante depuis ici)
        $cashRegister = null;
        if ($depotId) {
            try {
                $cashRegister = $this->cashRegisters->getOrCreateRegister($depot, $user);
            } catch (\Throwable) {
                $cashRegister = null;
            }
        }

        // Magasinier → vue dédiée
        if ($role === 'magasinier') {
            return view('admin.dashboard.magasinier-dashboard', [
                'stats' => $stats,
                'depot' => $depot,
                'selectedDepot' => $depot,
                'cashRegister' => $cashRegister,
                'appSettings' => app(\App\Services\Settings\AppSettingsService::class)->all(),
            ]);
        }

        return view('admin.dashboard.depot-dashboard', [
            'stats' => $stats,
            'depot' => $depot,
            'selectedDepot' => $depot,
            'layoutName' => $layoutName,
            'isGlobalView' => $isAdmin,
            'cashRegister' => $cashRegister,
            'appSettings' => app(\App\Services\Settings\AppSettingsService::class)->all(),
        ]);
    }

    public function index(Request $request): View|RedirectResponse
    {
        if ((string) ($request->user()?->role ?? '') === 'chef_stock') {
            return redirect()->route('admin.depot-dashboard');
        }

        $data = $this->dashboard->data();

        $izoNetworkPosts = IzoNetworkPost::query()
            ->with('creator:id,name')
            ->active()
            ->orderByDesc('published_at')
            ->take(5)
            ->get();

        $data['izoNetworkPosts'] = $izoNetworkPosts;
        $data['primaryIzoPost'] = $izoNetworkPosts->first();

        return view('admin.dashboard.index', $data);
    }
}
