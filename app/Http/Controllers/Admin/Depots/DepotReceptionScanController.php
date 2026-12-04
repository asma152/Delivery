<?php

namespace App\Http\Controllers\Admin\Depots;

use App\Http\Controllers\Controller;
use App\Models\Depot;
use App\Models\Order;
use App\Models\OrderHistory;
use App\Services\Cash\DepotCashRegisterService;
use App\Services\Settings\AppSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepotReceptionScanController extends Controller
{
    public function __construct(
        private readonly DepotCashRegisterService $depotService,
        private readonly AppSettingsService $settings,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $depot = $this->resolveDepot($request);
        $recentScans = $this->recentScans($user->id, 'depot_scan_reception_admin');

        return view('admin.depots.scan-reception', [
            'layoutName' => $this->layoutForUser($user),
            'selectedDepot' => $depot,
            'depotLabels' => $this->depotLabels($depot),
            'recentScans' => $recentScans,
            'appSettings' => $this->settings->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $depot = $this->resolveDepot($request);

        if (! $depot) {
            return back()->with('error', 'Aucun dépôt sélectionné ou affecté à votre compte.');
        }

        $validated = $request->validate([
            'scan_value' => ['required', 'string', 'max:255'],
        ]);

        $raw = trim($validated['scan_value']);
        $order = $this->findOrder($raw);

        if (! $order) {
            $decoded = $this->decodeAzerty($raw);
            $hint = $decoded !== $raw ? " Décodé possible : {$decoded}" : '';
            return back()->withInput()->with('error', "Colis introuvable : {$raw}.{$hint}");
        }

        $depotLabels = $this->depotLabels($depot);
        $previousStatus = (string) $order->order_status;
        $previousDepot = (string) $order->current_depot;

        $order->forceFill([
            'order_status' => 'Au dépôt',
            'current_depot' => $depot->displayLabel() ?: $depot->name,
        ])->save();

        OrderHistory::query()->create([
            'order_id' => $order->id,
            'actor_id' => $user->id,
            'action' => 'depot_scan_reception_admin',
            'title' => 'Réception scan dépôt',
            'description' => sprintf(
                'Colis reçu au dépôt %s par %s.',
                $depot->name,
                $user->name
            ),
            'field_changes' => [
                ['label' => 'Statut', 'old' => $previousStatus, 'new' => 'Au dépôt'],
                ['label' => 'Dépôt', 'old' => $previousDepot, 'new' => $order->current_depot],
            ],
        ]);

        return back()->with('success', $this->ref($order) . ' — reçu au dépôt.');
    }

    private function resolveDepot(Request $request): ?Depot
    {
        if ($request->filled('depot_id')) {
            $depotId = (int) $request->integer('depot_id');

            $allowed = $this->depotService->resolveDepotForUser($request->user(), true);
            if ($request->user()?->role === 'admin' || ! $allowed || (int) $allowed->id === $depotId) {
                return Depot::query()->find($depotId);
            }
        }

        return $this->depotService->resolveDepotForUser($request->user(), true);
    }

    private function recentScans(int $userId, string $action)
    {
        return OrderHistory::query()
            ->where('action', $action)
            ->where('actor_id', $userId)
            ->whereDate('created_at', today())
            ->latest()
            ->limit(50)
            ->with('order')
            ->get();
    }

    private function findOrder(string $value): ?Order
    {
        $candidates = collect([
            $value,
            $this->decodeAzerty($value),
            ltrim($value, '#'),
            ltrim($this->decodeAzerty($value), '#'),
        ])->map(fn ($v) => trim((string) $v))->filter()->unique()->values();

        foreach ($candidates as $candidate) {
            if (ctype_digit($candidate)) {
                $order = Order::query()->find((int) $candidate);
                if ($order) {
                    return $order;
                }
            }

            $order = Order::query()
                ->where('external_barcode', $candidate)
                ->orWhere('integration_barcode', $candidate)
                ->first();

            if ($order) {
                return $order;
            }
        }

        return null;
    }

    private function decodeAzerty(string $value): string
    {
        $hasAzerty = collect(['à', 'é', 'è', 'ç', '"', "'", '(', ')'])
            ->some(fn ($c) => str_contains($value, $c));

        if (! $hasAzerty) {
            return $value;
        }

        return strtr($value, [
            'à' => '0', '&' => '1', 'é' => '2', '"' => '3', "'" => '4',
            '(' => '5', '-' => '6', 'è' => '7', '_' => '8', 'ç' => '9',
            ')' => '-',
        ]);
    }

    private function depotLabels(?Depot $depot): array
    {
        if (! $depot) {
            return [];
        }

        return collect([$depot->displayLabel(), $depot->name])
            ->filter(fn (?string $label) => filled($label))
            ->unique()
            ->values()
            ->all();
    }

    private function layoutForUser($user): string
    {
        return (string) ($user?->role ?? '') === 'chef_stock'
            ? 'layouts.depot'
            : 'layouts.admin';
    }

    private function ref(Order $order): string
    {
        return '#CMD-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
    }
}
