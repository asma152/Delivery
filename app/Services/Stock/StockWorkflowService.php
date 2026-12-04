<?php

namespace App\Services\Stock;

use App\Models\Depot;
use App\Models\Order;
use App\Models\OrderHistory;
use App\Models\StockRule;
use App\Services\Notifications\AdminNotificationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StockWorkflowService
{
    public function scan(array $validated): void
    {
        $rule = $this->stockRule();

        $selectedDepot = $this->rememberSelectedDepot(
            (int) ($validated['depot_id'] ?? 0)
        );

        if (
            $rule->requires_depot &&
            (!$selectedDepot || $selectedDepot->status !== 'active')
        ) {
            throw new RuntimeException(
                'Choisissez un depot actif avant de scanner.'
            );
        }

        $barcode = trim((string) $validated['barcode']);
        $order = $this->findOrderFromScan($barcode);

        if (!$order) {
            throw new RuntimeException(
                "Cette commande n'existe pas dans le systeme. Veuillez verifier le barcode ou contacter l'expediteur."
            );
        }

        $orders = $this->validSessionOrders($rule);

        if ($orders->contains('id', $order->id)) {
            throw new RuntimeException(
                'Cette commande est deja scannee dans ce lot.'
            );
        }

        $this->ensureOrderCanEnterStock($order, $rule);

        $orders->push(
            $this->mapOrderForSession($order, $barcode)
        );

        session([
            'stock_orders' => $orders->values()->toArray(),
        ]);
    }

    public function confirm(array $validated): void
    {
        $rule = $this->stockRule();
        $orders = $this->validSessionOrders($rule);

        if ($orders->isEmpty()) {
            throw new RuntimeException(
                'Aucune commande a confirmer.'
            );
        }

        $selectedDepot = $this->rememberSelectedDepot(
            (int) ($validated['depot_id'] ?? 0)
        );

        if (
            $rule->requires_depot &&
            (!$selectedDepot || $selectedDepot->status !== 'active')
        ) {
            throw new RuntimeException(
                'Choisissez un depot actif.'
            );
        }

        $dbOrders = Order::query()
            ->whereIn('id', $orders->pluck('id')->all())
            ->get();

        DB::transaction(function () use (
            $dbOrders,
            $rule,
            $selectedDepot
        ) {
            foreach ($dbOrders as $order) {
                $this->ensureOrderCanEnterStock($order, $rule);

                $oldStatus = $order->order_status;
                $oldDepot = $order->current_depot;

                $newDepot = $rule->requires_depot && $selectedDepot
                    ? $selectedDepot->displayLabel()
                    : $order->current_depot;

                $order->update([
                    'order_status' => $rule->target_status,
                    'current_depot' => $newDepot,
                ]);

                OrderHistory::create([
                    'order_id' => $order->id,
                    'actor_id' => auth()->id(),
                    'action' => 'stock_received',
                    'title' => 'Commande entree au depot',
                    'description' => sprintf(
                        'Commande scannee au depot. Statut passe de %s a %s.',
                        $oldStatus,
                        $order->order_status
                    ),
                    'field_changes' => [
                        'order_status' => [
                            'old' => $oldStatus,
                            'new' => $order->order_status,
                        ],
                        'current_depot' => [
                            'old' => $oldDepot,
                            'new' => $order->current_depot,
                        ],
                    ],
                ]);

                app(AdminNotificationService::class)->forOrderStatus(
                    $order,
                    $oldStatus,
                    $order->order_status,
                    $order->sub_status
                );
            }
        });

        session()->forget([
            'stock_orders',
        ]);
    }

    public function updateRule(StockRule $rule, array $validated): void
    {
        $rule->update([
            'name' => $validated['name'],
            'icon' => $validated['icon'],
            'is_active' => (bool) ($validated['is_active'] ?? false),
            'view_roles' => array_values(array_unique($validated['view_roles'])),
            'execute_roles' => array_values(array_unique($validated['execute_roles'])),
            'allowed_statuses' => $this->fixedAllowedStatuses(),
            'requires_depot' => true,
            'target_status' => $this->fixedTargetStatus(),
        ]);
    }

    public function updateDepot(Depot $depot, array $validated): void
    {
        DB::transaction(function () use ($depot, $validated) {
            $isDefault = (bool) ($validated['is_default'] ?? false);

            if ($isDefault) {
                Depot::query()->where('id', '!=', $depot->id)->update(['is_default' => false]);
            } elseif ($depot->is_default && !Depot::query()->where('id', '!=', $depot->id)->where('is_default', true)->exists()) {
                $isDefault = true;
            }

            $depot->update([
                'name' => $validated['name'],
                'code' => $validated['code'],
                'location' => $validated['location'] ?? null,
                'status' => $validated['status'],
                'is_default' => $isDefault,
            ]);
        });
    }

    public function createDepot(array $validated): Depot
    {
        return DB::transaction(function () use ($validated) {
            $isDefault = (bool) ($validated['is_default'] ?? false);

            if (!Depot::query()->exists()) {
                $isDefault = true;
            }

            if ($isDefault) {
                Depot::query()->update(['is_default' => false]);
            }

            return Depot::query()->create([
                'name' => $validated['name'],
                'code' => $validated['code'],
                'location' => $validated['location'] ?? null,
                'status' => $validated['status'],
                'is_default' => $isDefault,
            ]);
        });
    }

    public function deleteDepot(Depot $depot): void
    {
        DB::transaction(function () use ($depot) {
            if (Depot::query()->count() <= 1) {
                throw new RuntimeException(
                    'Impossible de supprimer le dernier depot du systeme.'
                );
            }

            $depotLabel = $depot->displayLabel();
            $fallbackDepot = Depot::query()
                ->where('id', '!=', $depot->id)
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->first();

            if ($fallbackDepot) {
                Order::query()
                    ->where('current_depot', $depotLabel)
                    ->update([
                        'current_depot' => $fallbackDepot->displayLabel(),
                    ]);
            }

            $wasDefault = (bool) $depot->is_default;

            if ((int) session('stock_selected_depot_id', 0) === (int) $depot->id) {
                session()->forget('stock_selected_depot_id');
            }

            $depot->delete();

            if ($wasDefault && $fallbackDepot) {
                Depot::query()
                    ->whereKey($fallbackDepot->id)
                    ->update(['is_default' => true]);

                session(['stock_selected_depot_id' => $fallbackDepot->id]);
            }
        });
    }

    public function stockRule(): StockRule
    {
        $rule = StockRule::query()->firstOrCreate(
            ['key' => 'add-to-stock'],
            [
                'name' => 'Ajout au stock',
                'icon' => 'Package Plus',
                'is_active' => true,
                'view_roles' => ['admin', 'agent_stock', 'chef_stock'],
                'execute_roles' => ['admin', 'agent_stock', 'chef_stock'],
                'allowed_statuses' => $this->fixedAllowedStatuses(),
                'requires_depot' => true,
                'target_status' => $this->fixedTargetStatus(),
            ]
        );

        $shouldNormalize = ($rule->allowed_statuses ?? []) !== $this->fixedAllowedStatuses()
            || (bool) $rule->requires_depot !== true
            || $rule->target_status !== $this->fixedTargetStatus();

        if ($shouldNormalize) {
            $rule->update([
                'allowed_statuses' => $this->fixedAllowedStatuses(),
                'requires_depot' => true,
                'target_status' => $this->fixedTargetStatus(),
            ]);

            $rule->refresh();
        }

        return $rule;
    }

    public function validSessionOrders(StockRule $rule): Collection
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

    public function depots(): Collection
    {
        return Depot::query()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
    }

    public function roleOptions(): array
    {
        return [
            ['value' => 'admin', 'label' => 'Admin', 'color' => '#e11d48'],
            ['value' => 'agent_stock', 'label' => 'Agent de Stock', 'color' => '#7c3aed'],
            ['value' => 'chef_stock', 'label' => 'Chef de Stock', 'color' => '#4c1d95'],
            ['value' => 'livreur', 'label' => 'Livreur', 'color' => '#16a34a'],
            ['value' => 'livreur_prive', 'label' => 'Livreur Prive', 'color' => '#14b8a6'],
            ['value' => 'driver', 'label' => 'Livreur Systeme', 'color' => '#0f766e'],
            ['value' => 'financier', 'label' => 'Financier', 'color' => '#f97316'],
            ['value' => 'rh', 'label' => 'Ressources Humaines', 'color' => '#2563eb'],
            ['value' => 'service_client', 'label' => 'Service Client', 'color' => '#f59e0b'],
            ['value' => 'expediteur', 'label' => 'Expediteur', 'color' => '#ea580c'],
            ['value' => 'shipper', 'label' => 'Expediteur (alias shipper)', 'color' => '#c2410c'],
        ];
    }

    public function iconOptions(): array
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

    public function resolveSelectedDepot(Collection $activeDepots): ?Depot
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

    private function ensureOrderCanEnterStock(Order $order, StockRule $rule): void
    {
        if ($order->runsheets()->where('runsheets.status', 'open')->exists()) {
            throw new RuntimeException(
                'Cette commande est deja dans une runsheet active.'
            );
        }

        if ($order->order_status === $this->fixedTargetStatus()) {
            throw new RuntimeException(
                'Cette commande est deja au depot.'
            );
        }

        if ($order->order_status === 'En livraison') {
            throw new RuntimeException(
                'Cette commande est deja en livraison.'
            );
        }

        if ($order->order_status === 'Livré') {
            throw new RuntimeException(
                'Cette commande est deja livree.'
            );
        }

        if (!$this->isEligibleForStock($order, $rule)) {
            throw new RuntimeException(
                sprintf(
                    "Cette commande n'est pas eligible a l'entree en stock depuis le statut %s.",
                    $order->order_status ?: '-'
                )
            );
        }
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

        return collect([$base, preg_replace('/\s+/', '', $base)])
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

    private function fixedAllowedStatuses(): array
    {
        return ['En attente'];
    }

    private function fixedTargetStatus(): string
    {
        return 'Au dépôt';
    }
}
