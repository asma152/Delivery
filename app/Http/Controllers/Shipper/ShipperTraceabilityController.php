<?php

namespace App\Http\Controllers\Shipper;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShipperTraceabilityController extends Controller
{
    /**
     * Traçabilité accessible à l'expéditeur pour ses propres commandes.
     * Retourne exactement le même format JSON que l'endpoint admin.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = trim((string) ($request->string('q')));

        if ($query === '') {
            return response()->json(['found' => false]);
        }

        // Recherche de la commande — filtrée par shipper_id de l'expéditeur connecté
        $orderQuery = Order::query()
            ->where('shipper_id', $user->id)
            ->where(function ($q) use ($query) {
                if (ctype_digit($query)) {
                    $q->where('id', (int) $query);
                }
                $q->orWhere('external_barcode', $query)
                  ->orWhere('integration_barcode', $query)
                  ->orWhere('internal_reference', $query);
            })
            ->with([
                'histories' => fn ($b) => $b->with('actor:id,name')->latest()->take(50),
            ]);

        $order = $orderQuery->first();

        if (! $order) {
            return response()->json(['found' => false]);
        }

        // Historique complet
        $historyItems = $order->histories->map(fn (OrderHistory $h) => [
            'action'      => $h->action,
            'title'       => $h->title,
            'description' => $h->description,
            'actor'       => $h->actor?->name ?? 'Système',
            'date'        => $h->created_at?->format('d/m/Y'),
            'time'        => $h->created_at?->format('H:i'),
            'created_at'  => $h->created_at?->toIso8601String(),
        ])->values()->all();

        // Timeline simplifiée basée sur l'historique
        $timeline = collect($historyItems)
            ->filter(fn ($h) => filled($h['title']))
            ->values()
            ->all();

        return response()->json([
            'found' => true,
            'order' => [
                'id'             => $order->id,
                'client_name'    => $order->client_name,
                'phone'          => $order->phone,
                'city'           => $order->city,
                'address'        => $order->address ?? '',
                'current_status' => $order->order_status ?? 'En attente',
                'current_depot'  => $order->current_depot ?? '',
                'destination'    => $order->city,
                'voyage_number'  => null,
                'driver_name'    => null,
                'truck_registration' => null,
                'total'          => $order->total ?? 0,
                'payment_status' => $order->payment_status ?? '',
                'external_barcode' => $order->external_barcode ?? '',
            ],
            'timeline' => $timeline,
            'history'  => $historyItems,
        ]);
    }
}
