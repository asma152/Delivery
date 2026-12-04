<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Api\ShipperApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminApiController extends Controller
{
    public function __construct(private readonly ShipperApiService $api)
    {
    }

    public function index(Request $request): View
    {
        return view('admin.api.index', [
            'stats'    => $this->api->adminStats(),
            'shippers' => $this->api->shippersApiList(),
            'logs'     => $this->api->adminLogs(
                trim((string) $request->string('q')),
                $request->integer('shipper_id') ?: null,
                $request->integer('status_code') ?: null,
            ),
            'q'          => trim((string) $request->string('q')),
            'shipperId'  => $request->integer('shipper_id') ?: null,
            'statusCode' => $request->integer('status_code') ?: null,
        ]);
    }

    public function toggleShipperApi(Request $request, User $shipper): RedirectResponse
    {
        if (!in_array($shipper->role, ['expediteur', 'shipper'])) {
            return back()->with('error', 'Cet utilisateur n\'est pas un expéditeur.');
        }

        $newState = $this->api->toggleApi($shipper);

        return back()->with('success', 'API ' . ($newState ? 'activée' : 'désactivée') . ' pour ' . $shipper->name . '.');
    }

    public function generateShipperToken(User $shipper): RedirectResponse
    {
        if (!in_array($shipper->role, ['expediteur', 'shipper'])) {
            return back()->with('error', 'Cet utilisateur n\'est pas un expéditeur.');
        }

        // Le token en clair est retourné UNE SEULE FOIS et stocké en session flash.
        // En base : seul un hash SHA-256 est persisté — impossible de récupérer
        // le token original après cette réponse.
        $plainToken = $this->api->generateToken($shipper);

        return back()->with([
            'api_token_generated' => [
                'name'  => $shipper->name,
                'token' => $plainToken,
            ],
        ]);
    }

    public function revokeShipperToken(User $shipper): RedirectResponse
    {
        $this->api->revokeToken($shipper);

        return back()->with('success', 'Clé API révoquée pour ' . $shipper->name . '.');
    }
}
