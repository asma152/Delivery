<?php

namespace App\Http\Controllers\Shipper;

use App\Http\Controllers\Controller;
use App\Services\Api\ShipperApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipperApiPortalController extends Controller
{
    public function __construct(private readonly ShipperApiService $api)
    {
    }

    public function index(): View
    {
        $shipper = auth()->user();

        return view('shipper.api', [
            'shipper' => $shipper,
            'stats'   => $this->api->shipperStats($shipper),
            'logs'    => $this->api->recentLogs($shipper, 15),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $this->api->generateToken(auth()->user());

        return back()->with('success', 'Clé API générée avec succès.');
    }

    public function revoke(Request $request): RedirectResponse
    {
        $this->api->revokeToken(auth()->user());

        return back()->with('success', 'Clé API révoquée. Vous n\'avez plus accès à l\'API Wassili Route.');
    }

    public function toggle(Request $request): RedirectResponse
    {
        $newState = $this->api->toggleApi(auth()->user());

        return back()->with('success', $newState ? 'API activée.' : 'API désactivée.');
    }
}
