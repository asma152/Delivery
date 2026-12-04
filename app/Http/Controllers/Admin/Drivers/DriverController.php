<?php

namespace App\Http\Controllers\Admin\Drivers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Drivers\StoreDriverRequest;
use App\Http\Requests\Drivers\UpdateDriverRequest;
use App\Models\User;
use App\Services\Drivers\DriverService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverController extends Controller
{
    public function __construct(private readonly DriverService $drivers)
    {
    }

    public function index(Request $request): View
    {
        return view('admin.drivers.index', $this->drivers->indexData(trim((string) $request->string('search'))));
    }

    public function create(Request $request): View
    {
        return view('admin.drivers.profile', $this->drivers->createPageData((string) $request->string('tab', 'general')));
    }

    public function show(Request $request, User $driver): View
    {
        return view('admin.drivers.show', $this->drivers->detailPageData($driver, (string) $request->string('tab', 'general')));
    }

    public function edit(Request $request, User $driver): View
    {
        return view('admin.drivers.profile', $this->drivers->detailPageData($driver, (string) $request->string('tab', 'general')));
    }

    public function store(StoreDriverRequest $request): RedirectResponse
    {
        $driver = $this->drivers->create($request->validated());

        return redirect()
    ->route(request()->routeIs('hr.*') ? 'hr.drivers.show' : 'admin.drivers.show', $driver)
    ->with('success', 'Profil livreur cree avec succes.');
    }

    public function update(UpdateDriverRequest $request, User $driver): RedirectResponse
    {
        if (!$this->drivers->update($driver, $request->validated())) {
            return back()->with('error', "Cet utilisateur n'est pas un livreur.");
        }

        return redirect()
    ->route(request()->routeIs('hr.*') ? 'hr.drivers.show' : 'admin.drivers.show', $driver)
    ->with('success', 'Profil livreur mis a jour avec succes.');
    }

    public function destroy(User $driver): RedirectResponse
    {
        if (!$this->drivers->delete($driver)) {
            return back()->with('error', "Cet utilisateur n'est pas un livreur.");
        }

        return redirect()
            ->route('admin.drivers.index')
            ->with('success', 'Profil livreur supprime avec succes.');
    }

    public function toggleStatus(User $driver): RedirectResponse
    {
        if (!$this->drivers->toggleStatus($driver)) {
            return back()->with('error', "Cet utilisateur n'est pas un livreur.");
        }

        return back()->with('success', 'Statut du livreur mis a jour.');
    }
}
