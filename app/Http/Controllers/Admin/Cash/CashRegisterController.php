<?php

namespace App\Http\Controllers\Admin\Cash;

use App\Http\Controllers\Controller;
use App\Models\Depot;
use App\Models\DepotCashEntry;
use App\Models\DepotCashRegister;
use App\Models\User;
use App\Services\Cash\DepotCashRegisterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CashRegisterController extends Controller
{
    public function __construct(
        private readonly DepotCashRegisterService $cashRegisters
    ) {
    }

    /**
     * Ouvre ou recupere la caisse du jour pour le depot.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $role = (string) ($user->role ?? '');
        $depot = $this->depotForUser($user);

        $register = $this->cashRegisters->getOrCreateRegister($depot, $user);
        $register->load('entries.driver', 'opener', 'closer');

        $driverOptions = User::query()
            ->whereIn('role', ['livreur', 'livreur_prive', 'driver'])
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        $layoutName = $this->layoutForRole($role);

        return view('admin.cash.register', [
            'register' => $register,
            'entries' => $register->entries,
            'driverOptions' => $driverOptions,
            'depot' => $depot,
            'selectedDepot' => $depot,
            'layoutName' => $layoutName,
            'isManager' => $role === 'chef_stock',
            'isMagasinier' => $role === 'magasinier',
            'appSettings' => app(\App\Services\Settings\AppSettingsService::class)->all(),
        ]);
    }

    /**
     * Enregistre le montant recu d'un livreur.
     */
    public function recordEntry(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (!in_array((string) $user->role, ['magasinier', 'admin', 'chef_stock'], true)) {
            return back()->with('error', 'Action reservee au magasinier.');
        }

        $validated = $request->validate([
            'driver_id' => ['required', 'integer', 'exists:users,id'],
            'received_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:300'],
            'register_id' => ['required', 'integer', 'exists:depot_cash_registers,id'],
        ]);

        $register = DepotCashRegister::findOrFail((int) $validated['register_id']);
        $register = $this->cashRegisters->syncRegister($register);

        if (!$register->isOpen()) {
            return back()->with('error', 'La caisse est cloturee. Impossible de modifier.');
        }

        $received = (float) $validated['received_amount'];

        $entry = DepotCashEntry::query()->firstOrCreate(
            ['cash_register_id' => $register->id, 'driver_id' => (int) $validated['driver_id']],
            [
                'parcels_count' => 0,
                'expected_amount' => 0,
                'received_amount' => null,
                'status' => 'pending',
            ]
        );

        $expected = (float) $entry->expected_amount;
        $diff = $received - $expected;

        $entry->update([
            'received_amount' => $received,
            'difference' => $diff,
            'status' => $received >= $expected ? 'complete' : 'missing',
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => $user->id,
            'recorded_at' => now(),
        ]);

        $register->recalculateTotals();

        return back()->with('success', 'Remise enregistree pour ' . ($entry->driver?->name ?? 'livreur') . '.');
    }

    /**
     * Ajoute un livreur a la caisse en synchronisant son solde du jour.
     */
    public function addDriver(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'driver_id' => ['required', 'integer', 'exists:users,id'],
            'register_id' => ['required', 'integer', 'exists:depot_cash_registers,id'],
        ]);

        $register = DepotCashRegister::findOrFail((int) $validated['register_id']);
        $register = $this->cashRegisters->syncRegister($register);

        if (!$register->isOpen()) {
            return back()->with('error', 'Caisse cloturee.');
        }

        $driver = User::findOrFail((int) $validated['driver_id']);
        $entry = $register->entries->firstWhere('driver_id', $driver->id);
        $expected = (float) ($entry?->expected_amount ?? 0);

        return back()->with('success', $driver->name . ' ajoute a la caisse. Solde du jour : ' . number_format($expected, 0, ',', ' ') . ' TND');
    }

    /**
     * Cloture la caisse.
     */
    public function close(Request $request, int $register): RedirectResponse
    {
        $user = $request->user();

        if (!in_array((string) $user->role, ['chef_stock', 'admin'], true)) {
            return back()->with('error', 'Action reservee au responsable depot.');
        }

        $reg = DepotCashRegister::findOrFail($register);
        $reg = $this->cashRegisters->syncRegister($reg);

        $missing = (float) $reg->total_missing;

        if ($missing > 0) {
            return back()->with(
                'error',
                'Clôture impossible — manque de ' . number_format($missing, 3, ',', ' ') . ' TND. '
                . 'Réglez toutes les remises avant de clôturer la caisse.'
            );
        }

        $reg->update([
            'status' => 'closed',
            'closed_by' => $user->id,
            'closed_at' => now(),
        ]);

        return back()->with('success', 'Caisse du ' . $reg->register_date->format('d/m/Y') . ' clôturée avec succès.');
    }

    /**
     * Rouvre la caisse.
     */
    public function reopen(Request $request, int $register): RedirectResponse
    {
        $user = $request->user();

        if (!in_array((string) $user->role, ['chef_stock', 'admin'], true)) {
            return back()->with('error', 'Action reservee au responsable depot.');
        }

        $reg = DepotCashRegister::findOrFail($register);
        $reg->update([
            'status' => 'open',
            'closed_by' => null,
            'closed_at' => null,
        ]);

        return back()->with('success', 'Caisse rouverte.');
    }

    /**
     * Cree un compte magasinier rattache au depot du responsable.
     */
    public function createMagasinier(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (!in_array((string) $user->role, ['chef_stock', 'admin'], true)) {
            return back()->with('error', 'Action reservee au responsable depot.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $depot = $this->depotForUser($user);

        $newUser = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => 'magasinier',
            'status' => 'active',
            'email_verified_at' => now(),
            'created_by' => $user->id,
        ]);

        if ($depot) {
            $depot->drivers()->syncWithoutDetaching([$newUser->id]);
        }

        return back()->with('success', 'Compte magasinier cree : ' . $newUser->name . ' (' . $newUser->email . ')');
    }

    private function depotForUser(User $user): ?Depot
    {
        return $this->cashRegisters->resolveDepotForUser($user);
    }

    private function layoutForRole(string $role): string
    {
        return match ($role) {
            'chef_stock' => 'layouts.depot',
            'magasinier' => 'layouts.magasinier',
            default => 'layouts.admin',
        };
    }
}
