<?php

namespace App\Services\Api;

use App\Models\ApiLog;
use App\Models\Order;
use App\Models\OrderHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShipperApiService
{
    /* ──────────────────────────────────────────────
       TOKEN MANAGEMENT
    ────────────────────────────────────────────── */

    /**
     * Génère un token API sécurisé, stocke son hash SHA-256 en base
     * et retourne le token en clair UNE SEULE FOIS.
     *
     * Le token en clair n'est jamais sauvegardé — impossible de le retrouver
     * après génération (fonctionnement identique à GitHub/Stripe personal tokens).
     *
     * @return string  Token en clair à afficher une seule fois à l'admin
     */
    public function generateToken(User $shipper): string
    {
        // Entropie élevée : 40 octets aléatoires ≈ 320 bits
        $plain = Str::random(40);

        $shipper->update([
            'api_key'              => hash('sha256', $plain),
            'api_enabled'          => true,
            'api_key_generated_at' => now(),
        ]);

        return $plain; // À afficher UNE SEULE FOIS — jamais stocké en clair
    }

    public function revokeToken(User $shipper): void
    {
        $shipper->update([
            'api_key'              => null,
            'api_enabled'          => false,
            'api_key_generated_at' => null,
        ]);
    }

    public function toggleApi(User $shipper): bool
    {
        $newState = !$shipper->api_enabled;
        $shipper->update(['api_enabled' => $newState]);
        return $newState;
    }

    /* ──────────────────────────────────────────────
       CREATE PICKUP (Order in Wassili Route)
    ────────────────────────────────────────────── */

    public function createPickup(User $shipper, array $data): array
    {
        return DB::transaction(function () use ($shipper, $data) {
            $order = Order::create([
                'client_name'            => $data['nomResponsableDestination'],
                'phone'                  => $data['telContactDestination'],
                'city'                   => $data['gouvernoratDestination'],
                'locality'               => $data['delegationDestination'] . ($data['localiteDestination'] ? ', ' . $data['localiteDestination'] : ''),
                'address'                => $data['adresseDestination'],
                'total'                  => (float) $data['prixTotal'],
                'quantity'               => (int) ($data['quantite'] ?? 1),
                'items_count'            => (int) ($data['quantite'] ?? 1),
                'package_count'          => (int) ($data['quantite'] ?? 1),
                'content'                => $data['nomProduit'],
                'notes'                  => $data['description'] ?? null,
                'external_barcode'       => $data['reference'] ?? null,
                'fragile'                => filter_var($data['fragile'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'allow_open'             => filter_var($data['allowOpening'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'is_exchange'            => filled($data['produit echange'] ?? null) && $data['produit echange'] !== 'false',
                'order_status'           => 'En attente',
                'payment_status'         => 'Non payé',
                'payment_method'         => 'COD',
                'shipper_id'             => $shipper->id,
                'shipper_delivered_rate' => $shipper->delivered_rate ?? 0,
                'shipper_returned_rate'  => $shipper->returned_rate  ?? 0,
                'shipper_tax_rate'       => $shipper->tax_rate        ?? 0,
                'tracking_enabled'       => true,
                'sender'                 => $data['nomContactSource'] ?? $shipper->name,
                'integration_name'       => 'API_WASSILI',
                'integration_sent_at'    => now(),
            ]);

            // Generate tracking number: WR-YYYY-XXXXXXXX
            $tracking = 'WR-' . now()->format('Y') . '-' . str_pad((string) $order->id, 7, '0', STR_PAD_LEFT);

            // Store tracking in external_barcode if not already set
            if (!$order->external_barcode) {
                $order->update(['external_barcode' => $tracking]);
            }

            // History
            OrderHistory::create([
                'order_id'    => $order->id,
                'actor_id'    => null,
                'action'      => 'api_created',
                'title'       => 'Pickup créé via API',
                'description' => 'Commande créée via l\'API Wassili Route par ' . $shipper->name . '.',
            ]);

            return [
                'pickup' => [
                    'id'             => $order->id,
                    'trackingNumber' => $tracking,
                    'status'         => 'Created',
                    'reference'      => $order->external_barcode,
                    'prix total'     => (float) $order->total,
                    'destination'    => $order->client_name,
                    'phone'          => $order->phone,
                    'city'           => $order->city,
                    'created_at'     => $order->created_at->toDateTimeString(),
                ],
                'expediteur' => $shipper->name,
            ];
        });
    }

    /* ──────────────────────────────────────────────
       GET STATUS
    ────────────────────────────────────────────── */

    public function getStatus(User $shipper, string $tracking): ?array
    {
        $order = $this->resolveOrder($shipper, $tracking);
        if (!$order) {
            return null;
        }
        return $this->formatStatus($order);
    }

    public function getManyStatuses(User $shipper, array $trackings): array
    {
        $results = [];
        foreach ($trackings as $tracking) {
            $order = $this->resolveOrder($shipper, (string) $tracking);
            if ($order) {
                $results[] = $this->formatStatus($order);
            }
        }
        return $results;
    }

    /* ──────────────────────────────────────────────
       TRACK (public — no shipper restriction)
    ────────────────────────────────────────────── */

    public function track(string $tracking): ?array
    {
        $order = $this->resolveOrderPublic($tracking);
        if (!$order) {
            return null;
        }

        $histories = $order->histories->map(fn($h) => [
            'id'     => $h->id,
            'status' => $h->action,
            'title'  => $h->title,
            'date'   => optional($h->created_at)->toDateTimeString(),
            'reason' => $h->description,
        ])->values()->all();

        return [
            'pickup' => [
                'id'             => $order->id,
                'trackingNumber' => $order->external_barcode ?? ('WR-' . now()->format('Y') . '-' . str_pad((string) $order->id, 7, '0', STR_PAD_LEFT)),
                'status'         => $order->order_status,
                'client_name'    => $order->client_name,
                'client_phone'   => $order->phone,
                'city'           => $order->city,
                'address'        => $order->address,
                'prix'           => (float) $order->total,
                'created_at'     => optional($order->created_at)->toDateTimeString(),
                'updated_at'     => optional($order->updated_at)->toDateTimeString(),
            ],
            'historiques' => $histories,
        ];
    }

    /* ──────────────────────────────────────────────
       ZONES (cities available)
    ────────────────────────────────────────────── */

    public function zones(): array
    {
        // Return distinct cities/localities from existing orders
        $cities = Order::query()
            ->select('city', 'locality')
            ->whereNotNull('city')
            ->groupBy('city', 'locality')
            ->orderBy('city')
            ->orderBy('locality')
            ->get();

        $result = [];
        foreach ($cities as $row) {
            $gov = trim((string) $row->city);
            $loc = trim((string) ($row->locality ?? ''));

            if ($gov === '') continue;

            if (!isset($result[$gov])) {
                $result[$gov] = [];
            }

            if ($loc !== '') {
                $result[$gov][$loc] = ['localite' => $loc];
            }
        }

        return $result;
    }

    /* ──────────────────────────────────────────────
       SHIPPER PROFILE
    ────────────────────────────────────────────── */

    public function profile(User $shipper): array
    {
        return [
            'shipper_id'        => $shipper->id,
            'name'              => $shipper->name,
            'email'             => $shipper->email,
            'phone'             => $shipper->phone,
            'status'            => $shipper->status,
            'delivery_rate'     => (float) ($shipper->delivered_rate ?? 0),
            'return_rate'       => (float) ($shipper->returned_rate  ?? 0),
            'api_enabled'       => (bool)  $shipper->api_enabled,
            'total_orders'      => Order::where('shipper_id', $shipper->id)->count(),
            'api_calls_today'   => ApiLog::where('user_id', $shipper->id)
                ->whereDate('created_at', today())->count(),
        ];
    }

    /* ──────────────────────────────────────────────
       STATS for portal
    ────────────────────────────────────────────── */

    public function shipperStats(User $shipper): array
    {
        $base = ApiLog::where('user_id', $shipper->id);

        return [
            'total_calls'   => (clone $base)->count(),
            'calls_today'   => (clone $base)->whereDate('created_at', today())->count(),
            'calls_month'   => (clone $base)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'success_rate'  => $this->successRate($shipper),
            'last_call'     => (clone $base)->latest()->value('created_at'),
            'pickups_created' => (clone $base)->where('endpoint', 'like', '%pickups%')->where('status_code', 200)->count(),
        ];
    }

    public function recentLogs(User $shipper, int $limit = 20): \Illuminate\Support\Collection
    {
        return ApiLog::where('user_id', $shipper->id)
            ->latest()
            ->limit($limit)
            ->get();
    }

    /* ──────────────────────────────────────────────
       ADMIN MONITORING
    ────────────────────────────────────────────── */

    public function adminStats(): array
    {
        $base = ApiLog::query();

        return [
            'total_calls'  => (clone $base)->count(),
            'today'        => (clone $base)->whereDate('created_at', today())->count(),
            'this_month'   => (clone $base)->whereMonth('created_at', now()->month)->count(),
            'errors'       => (clone $base)->where('status_code', '>=', 400)->count(),
            'active_shippers' => User::whereIn('role', ['expediteur', 'shipper'])
                ->whereNotNull('api_key')->count(),
        ];
    }

    public function adminLogs(string $q = '', ?int $shipperId = null, ?int $statusCode = null, int $perPage = 25): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = ApiLog::with('shipper:id,name,email')
            ->latest();

        if ($shipperId) {
            $query->where('user_id', $shipperId);
        }
        if ($statusCode) {
            $query->where('status_code', $statusCode);
        }
        if ($q !== '') {
            $query->where(function ($q2) use ($q) {
                $q2->where('endpoint', 'like', "%{$q}%")
                    ->orWhere('ip_address', 'like', "%{$q}%")
                    ->orWhereHas('shipper', fn($s) => $s->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%"));
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function shippersApiList(): \Illuminate\Support\Collection
    {
        return User::whereIn('role', ['expediteur', 'shipper'])
            ->select(['id', 'name', 'email', 'api_key', 'api_enabled', 'api_key_generated_at', 'status'])
            ->withCount(['apiLogs as total_calls', 'orders'])
            ->orderBy('name')
            ->get();
    }

    /* ──────────────────────────────────────────────
       PRIVATE HELPERS
    ────────────────────────────────────────────── */

    private function resolveOrder(User $shipper, string $tracking): ?Order
    {
        $id = (int) preg_replace('/[^0-9]/', '', $tracking);

        return Order::where('shipper_id', $shipper->id)
            ->where(function ($q) use ($tracking, $id) {
                $q->where('external_barcode', $tracking);
                if ($id > 0) {
                    $q->orWhere('id', $id);
                }
            })
            ->with('histories')
            ->first();
    }

    private function resolveOrderPublic(string $tracking): ?Order
    {
        $id = (int) preg_replace('/[^0-9]/', '', $tracking);

        $query = Order::with('histories')
            ->where('tracking_enabled', true);

        if ($id > 0) {
            $query->where(fn($q) => $q->where('id', $id)->orWhere('external_barcode', $tracking));
        } else {
            $query->where('external_barcode', $tracking);
        }

        return $query->first();
    }

    private function formatStatus(Order $order): array
    {
        $tracking = $order->external_barcode ?? ('WR-' . now()->format('Y') . '-' . str_pad((string) $order->id, 7, '0', STR_PAD_LEFT));

        return [
            'pickupId'      => (string) $order->id,
            'trackingNumber'=> $tracking,
            'status'        => $order->order_status,
            'sub_status'    => $order->sub_status,
            'reference'     => $order->external_barcode,
            'client_name'   => $order->client_name,
            'client_phone'  => $order->phone,
            'city'          => $order->city,
            'updated_at'    => optional($order->updated_at)->toDateTimeString(),
        ];
    }

    private function successRate(User $shipper): float
    {
        $total   = ApiLog::where('user_id', $shipper->id)->count();
        if ($total === 0) return 100.0;
        $success = ApiLog::where('user_id', $shipper->id)->where('status_code', '<', 400)->count();
        return round($success / $total * 100, 1);
    }
}
