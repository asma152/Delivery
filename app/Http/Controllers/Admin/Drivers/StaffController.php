<?php

namespace App\Http\Controllers\Admin\Drivers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StoreStaffRequest;
use App\Http\Requests\Staff\UpdateStaffRequest;
use App\Models\User;
use App\Services\Staff\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class StaffController extends Controller
{
    public function __construct(private readonly StaffService $staff)
    {
    }

    public function index(Request $request): View
    {
        return view('admin.staff.index', $this->staff->indexData(
            trim((string) $request->string('search')),
            trim((string) $request->string('portal'))
        ));
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        $this->staff->create($request->validated());

        return redirect()
            ->route('admin.staff.index')
            ->with('success', 'Compte personnel cree avec succes.');
    }

    public function update(UpdateStaffRequest $request, User $staff): RedirectResponse
    {
        if (!$this->staff->update($staff, $request->validated())) {
            return back()->with('error', "Cet utilisateur n'est pas un personnel interne.");
        }

        return redirect()
            ->route('admin.staff.index')
            ->with('success', 'Compte personnel mis a jour avec succes.');
    }

    public function setStatus(Request $request, User $staff): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,inactive,suspended'],
        ]);

        try {
            if (!$this->staff->setStatus($staff, $validated['status'])) {
                return back()->with('error', "Cet utilisateur n'est pas un personnel interne.");
            }
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Statut du personnel mis a jour.');
    }

    public function revokeAccess(User $staff): RedirectResponse
    {
        try {
            if (!$this->staff->revokeAccess($staff)) {
                return back()->with('error', 'Impossible de retirer les acces de ce compte.');
            }
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Acces du personnel retires.');
    }

    public function resetPassword(User $staff): RedirectResponse
    {
        try {
            $result = $this->staff->resetPassword($staff);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        // On stocke le résultat en session flash — affiché UNE SEULE FOIS dans la vue
        return redirect()
            ->route('admin.staff.index')
            ->with('password_reset', $result);
    }
}
