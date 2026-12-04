<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CreatePickupApiRequest;
use App\Models\User;
use App\Services\Api\ShipperApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShipperApiController extends Controller
{
    public function __construct(private readonly ShipperApiService $api)
    {
    }

    /* ──────────────────────────────────────────────
       POST /api/v1/pickups
       Créer un pickup (commande)
    ────────────────────────────────────────────── */

    public function createPickup(CreatePickupApiRequest $request): JsonResponse
    {
        $shipper = $this->shipper($request);

        // $request->validated() — uniquement les champs déclarés et validés, jamais $request->all()
        try {
            $result = $this->api->createPickup($shipper, $request->validated());
            return response()->json($result, 201);
        } catch (\Throwable $e) {
            report($e); // Journalise l'erreur interne sans l'exposer au client
            return $this->error('Erreur lors de la création du pickup. Veuillez réessayer.', 500);
        }
    }

    /* ──────────────────────────────────────────────
       POST /api/v1/pickups/{tracking}/status
       Récupérer le statut d'un pickup
    ────────────────────────────────────────────── */

    public function getStatus(Request $request, string $trackingNumber): JsonResponse
    {
        $shipper = $this->shipper($request);

        $result = $this->api->getStatus($shipper, $trackingNumber);

        if (!$result) {
            return $this->error('Pickup introuvable ou accès non autorisé.', 404);
        }

        return response()->json($result);
    }

    /* ──────────────────────────────────────────────
       POST /api/v1/pickups/statuses
       Récupérer les statuts de plusieurs pickups
    ────────────────────────────────────────────── */

    public function getManyStatuses(Request $request): JsonResponse
    {
        $shipper = $this->shipper($request);

        $validated = $request->validate([
            'tracking_numbers'   => ['required', 'array', 'min:1', 'max:100'],
            'tracking_numbers.*' => ['required', 'string', 'max:100', 'regex:/^[\w\-\/\.]+$/'],
        ]);

        $results = $this->api->getManyStatuses($shipper, $validated['tracking_numbers']);

        return response()->json($results);
    }

    /* ──────────────────────────────────────────────
       POST /api/v1/track
       Suivi public d'un colis
    ────────────────────────────────────────────── */

    public function track(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'track' => ['required', 'string', 'max:100', 'regex:/^[\w\-\/\.]+$/'],
        ]);

        $result = $this->api->track($validated['track']);

        if (!$result) {
            return $this->error('Colis introuvable.', 404);
        }

        return response()->json($result);
    }

    /* ──────────────────────────────────────────────
       GET /api/v1/zones
       Zones / villes disponibles
    ────────────────────────────────────────────── */

    public function zones(): JsonResponse
    {
        return response()->json($this->api->zones());
    }

    /* ──────────────────────────────────────────────
       POST /api/v1/profile
       Profil du compte expéditeur
    ────────────────────────────────────────────── */

    public function profile(Request $request): JsonResponse
    {
        $shipper = $this->shipper($request);
        return response()->json($this->api->profile($shipper));
    }

    /* ──────────────────────────────────────────────
       PRIVATE HELPERS
    ────────────────────────────────────────────── */

    private function shipper(Request $request): User
    {
        return $request->attributes->get('api_shipper');
    }

    private function error(string $message, int $code): JsonResponse
    {
        return response()->json([
            'error'   => $message,
            'code'    => $code,
            'status'  => 'error',
        ], $code);
    }
}
