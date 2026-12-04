<?php

namespace App\Http\Controllers\Admin\Returns;

use App\Http\Controllers\Controller;
use App\Models\Depot;
use App\Models\Order;
use App\Models\OrderHistory;
use App\Services\Cash\DepotCashRegisterService;
use App\Services\Settings\AppSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepotReturnScanController extends Controller
{
    public function __construct(
        private readonly DepotCashRegisterService $depotService,
        private readonly AppSettingsService $settings,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $depot = $this->resolveDepot($request);

        $recentScans = OrderHistory::query()
            ->where('action', 'driver_return_scan_depot')
            ->where('actor_id', $user->id)
            ->whereDate('created_at', today())
            ->latest()
            ->limit(50)
            ->with('order')
            ->get();

        return view('admin.returns.driver-scan', [
            'layoutName' => $this->layoutForUser($user),
            'selectedDepot' => $depot,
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
            'scan_value'  => ['required', 'string', 'max:255'],
            'return_type' => ['nullable', 'string', \Illuminate\Validation\Rule::in(['depot', 'final', 'dated'])],
            'return_date' => ['nullable', 'date', 'after_or_equal:today', 'before_or_equal:' . now()->addWeek()->toDateString()],
        ]);

        $raw = trim($validated['scan_value']);
        $order = $this->findOrder($raw);

        if (! $order) {
            $decoded = $this->decodeAzerty($raw);
            $hint = $decoded !== $raw ? " Décodé possible : {$decoded}" : '';
            return back()->withInput()->with('error', "Colis introuvable : {$raw}.{$hint}");
        }

        $oldStatus    = (string) $order->order_status;
        $oldSubStatus = (string) $order->sub_status;
        $oldDepot     = (string) $order->current_depot;
        $returnType   = $validated['return_type'] ?? 'depot';
        $returnDate   = $validated['return_date'] ?? null;

        [$newStatus, $newSubStatus, $message, $actionLabel] = $this->resolveReturnActionByType($order, $returnType, $returnDate);

        $order->forceFill([
            'order_status' => $newStatus,
            'sub_status' => $newSubStatus,
            'current_depot' => $depot->displayLabel() ?: $depot->name,
        ])->save();

        OrderHistory::query()->create([
            'order_id' => $order->id,
            'actor_id' => $user->id,
            'action' => 'driver_return_scan_depot',
            'title' => 'Scan retour livreur',
            'description' => sprintf(
                '%s au dépôt %s par %s.',
                $actionLabel,
                $depot->name,
                $user->name
            ),
            'field_changes' => [
                ['label' => 'Statut', 'old' => $oldStatus, 'new' => $newStatus],
                ['label' => 'Sous-statut', 'old' => $oldSubStatus, 'new' => $newSubStatus],
                ['label' => 'Dépôt', 'old' => $oldDepot, 'new' => $order->current_depot],
            ],
        ]);

        return back()->with('success', $this->ref($order) . ' — ' . $message);
    }

    private function resolveReturnActionByType(Order $order, string $type, ?string $returnDate): array
    {
        if ($type === 'final') {
            return [
                'Retour final',
                $order->sub_status ?: 'Classé retour définitif',
                'retour définitif classé.',
                'Retour définitif',
            ];
        }

        if ($type === 'dated' && $returnDate) {
            $dateFormatted = \Carbon\Carbon::parse($returnDate)->format('d/m/Y');
            $subStatus = "reporté daté - {$dateFormatted}";
            return [
                'Retour dépôt',
                $subStatus,
                "retour daté — re-livraison prévue le {$dateFormatted}.",
                'Retour daté',
            ];
        }

        // Type 'depot' ou fallback
        return [
            'Retour reçu',
            $order->sub_status ?: 'Reçu au dépôt',
            'retour reçu au dépôt.',
            'Retour dépôt',
        ];
    }

    private function resolveReturnAction(Order $order): array
    {
        return $this->resolveReturnActionByType($order, 'depot', null);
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

    private function normalizeStatus(string $status): string
    {
        $status = mb_strtolower(trim($status));
        $status = strtr($status, [
            'é' => 'e', 'è' => 'e', 'ê' => 'e',
            'à' => 'a', 'â' => 'a',
            'ô' => 'o',
            'û' => 'u',
            'î' => 'i',
        ]);

        return $status;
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
