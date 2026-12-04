<?php

namespace App\Http\Controllers\Admin\Drivers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Drivers\StoreShipperRequest;
use App\Http\Requests\Drivers\UpdateShipperRequest;
use App\Models\DriverActivityLog;
use App\Models\User;
use App\Services\Drivers\ShipperService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ShipperController extends Controller
{
    public function __construct(private readonly ShipperService $shippers)
    {
    }

    public function index(Request $request): View
    {
        return view('admin.shippers.index', $this->shippers->indexData(trim((string) $request->string('search'))));
    }

    public function create(): View
    {
        return view('admin.shippers.profile', $this->shippers->createPageData());
    }

    public function show(Request $request, User $shipper): View|RedirectResponse
    {
        if (!$this->shippers->isShipper($shipper)) {
            return redirect()
                ->route('admin.shippers.index')
                ->with('error', "Cet utilisateur n'est pas un expéditeur.");
        }

        DriverActivityLog::create([
            'driver_id'   => $shipper->id,
            'actor_id'    => $request->user()?->id,
            'type'        => 'shipper_view',
            'title'       => 'Consultation du profil expéditeur',
            'description' => 'Vue du tableau de bord expéditeur ' . $shipper->name,
            'context'     => ['ip' => $request->ip(), 'portal' => 'admin'],
        ]);

        return view('admin.shippers.show', $this->shippers->detailData($shipper, 'admin'));
    }

    public function edit(Request $request, User $shipper): View|RedirectResponse
    {
        try {
            DriverActivityLog::create([
                'driver_id'   => $shipper->id,
                'actor_id'    => $request->user()?->id,
                'type'        => 'shipper_edit_view',
                'title'       => 'Ouverture formulaire édition expéditeur',
                'description' => 'Accès au formulaire de modification de ' . $shipper->name,
                'context'     => ['ip' => $request->ip(), 'portal' => 'admin'],
            ]);

            return view('admin.shippers.profile', $this->shippers->editPageData($shipper));
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('admin.shippers.index')
                ->with('error', $exception->getMessage());
        }
    }

    public function store(StoreShipperRequest $request): RedirectResponse
    {
        $shipper = $this->shippers->create($request->validated());

        return redirect()
            ->route('admin.shippers.edit', $shipper)
            ->with('success', 'Expéditeur créé avec succès.');
    }

    public function update(UpdateShipperRequest $request, User $shipper): RedirectResponse
    {
        if (!$this->shippers->update($shipper, $request->validated())) {
            return back()->with('error', "Cet utilisateur n'est pas un expéditeur.");
        }

        return redirect()
            ->route('admin.shippers.edit', $shipper)
            ->with('success', 'Expéditeur mis à jour avec succès.');
    }

    public function destroy(User $shipper): RedirectResponse
    {
        if (!$this->shippers->delete($shipper)) {
            return back()->with('error', "Cet utilisateur n'est pas un expéditeur.");
        }

        return redirect()
            ->route('admin.shippers.index')
            ->with('success', 'Expéditeur supprimé avec succès.');
    }

    public function toggleStatus(User $shipper): RedirectResponse
    {
        if (!$this->shippers->toggleStatus($shipper)) {
            return back()->with('error', "Cet utilisateur n'est pas un expéditeur.");
        }

        return back()->with('success', "Statut de l'expéditeur mis à jour.");
    }

    public function setStatus(Request $request, User $shipper): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,inactive,suspended'],
        ]);

        if (!$this->shippers->setStatus($shipper, (string) $validated['status'])) {
            return back()->with('error', "Cet utilisateur n'est pas un expéditeur.");
        }

        return back()->with('success', "Statut de l'expéditeur mis à jour.");
    }
}
