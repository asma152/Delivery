<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Support\Roles\RoleCatalog;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user()
            ->load([
                'depots' => fn ($query) => $query
                    ->orderByDesc('is_default')
                    ->orderBy('name'),
            ])
            ->loadCount([
                'assignedRunsheets',
                'openedRunsheets',
                'closedRunsheets',
                'shipperOrders',
                'orderHistoryEntries',
            ]);

        return view('profile.edit', [
            'user' => $user,
            'accountMeta' => $this->accountMeta($user),
            'profileStats' => $this->profileStats($user),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        foreach ([
            'name',
            'email',
            'phone',
            'address',
            'cin',
            'vat_number',
            'vehicle_registration',
        ] as $field) {
            if (array_key_exists($field, $validated)) {
                $user->{$field} = $validated[$field];
            }
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        if ($request->hasFile('profile_photo')) {
    if ($user->profile_photo_path) {
        Storage::disk('public')->delete($user->profile_photo_path);
    }

    $user->profile_photo_path = $request->file('profile_photo')->store('profile-photos', 'public');
}

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function photo(Request $request, User $user): BinaryFileResponse
    {
        $viewer = $request->user();

        // Autorisation : l'utilisateur peut voir sa propre photo,
        // les admins/super_admins peuvent voir toutes les photos,
        // les membres du staff interne peuvent voir les photos (nécessaire pour l'UI admin).
        $canView = $viewer !== null && (
            (int) $viewer->id === (int) $user->id
            || in_array((string) $viewer->role, ['admin', 'super_admin'], true)
            || \App\Support\Roles\RoleCatalog::portal((string) $viewer->role) === 'admin'
        );

        if (!$canView) {
            abort(403, 'Accès non autorisé.');
        }

        $resolvedPath = $user->resolvedProfilePhotoPath();

        if ($resolvedPath !== null) {
            return response()->file($resolvedPath, [
                'Cache-Control' => 'private, max-age=3600',
            ]);
        }

        return response()->file(public_path('images/depot-placeholder.svg'), [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($this->isDriverRole($user), 403);

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    private function accountMeta(User $user): array
    {
        $role = (string) ($user->role ?? '');

        return [
            'role_label' => $this->roleLabel($role),
            'status_label' => ($user->status ?? 'inactive') === 'active' ? 'Actif' : 'Inactif',
            'status_tone' => ($user->status ?? 'inactive') === 'active' ? 'success' : 'danger',
            'type_label' => $this->accountTypeLabel($role),
            'verification_label' => $user->email_verified_at ? 'Email verifie' : 'Email non verifie',
            'verification_tone' => $user->email_verified_at ? 'success' : 'warning',
            'member_since' => optional($user->created_at)->format('d/m/Y'),
            'last_login' => optional($user->last_login_at)->format('d/m/Y H:i') ?: 'Jamais connecte',
            'has_operational_pricing' => in_array(RoleCatalog::portal($role), ['shipper', 'driver'], true),
            'is_shipper' => RoleCatalog::isPortalRole($role, 'shipper'),
            'is_driver' => RoleCatalog::isPortalRole($role, 'driver'),
            'access_scopes' => $this->accessScopes($role),
        ];
    }

    private function profileStats(User $user): array
    {
        $role = (string) ($user->role ?? '');
        $portal = RoleCatalog::portal($role);

        $primaryMetric = match (true) {
            $portal === 'shipper' => [
                'label' => 'Commandes expediteur',
                'value' => number_format((int) $user->shipper_orders_count, 0, ',', ' '),
                'caption' => 'Historique de commandes liees a ce compte',
                'tone' => 'orange',
            ],
            $portal === 'driver' => [
                'label' => 'Runsheets assignees',
                'value' => number_format((int) $user->assigned_runsheets_count, 0, ',', ' '),
                'caption' => 'Tournees liees a ce profil',
                'tone' => 'blue',
            ],
            default => [
                'label' => 'Runsheets ouvertes',
                'value' => number_format((int) $user->opened_runsheets_count, 0, ',', ' '),
                'caption' => 'Operations initiees depuis ce compte',
                'tone' => 'purple',
            ],
        };

        return [
            [
                'label' => 'Depots attribues',
                'value' => number_format((int) $user->depots->count(), 0, ',', ' '),
                'caption' => $user->depots->isNotEmpty()
                    ? $user->depots->pluck('code')->join(' / ')
                    : 'Aucune affectation depot',
                'tone' => 'purple',
            ],
            $primaryMetric,
            [
                'label' => 'Actions historisees',
                'value' => number_format((int) $user->order_history_entries_count, 0, ',', ' '),
                'caption' => 'Traces metier rattachees au compte',
                'tone' => 'green',
            ],
            [
                'label' => 'Derniere connexion',
                'value' => optional($user->last_login_at)->format('d/m/Y') ?: '--',
                'caption' => optional($user->last_login_at)->format('H:i') ?: 'Aucune activite recensee',
                'tone' => 'blue',
            ],
        ];
    }

    private function roleLabel(string $role): string
    {
        return RoleCatalog::label($role);
    }

    private function accountTypeLabel(string $role): string
    {
        return match (RoleCatalog::portal($role)) {
            'shipper' => 'Compte partenaire',
            'driver' => 'Compte operationnel',
            'hr' => 'Compte RH / Finance',
            default => 'Compte interne',
        };
    }

    private function accessScopes(string $role): array
    {
        return match (RoleCatalog::portal($role)) {
            'admin' => RoleCatalog::managesDepots($role)
                ? ['Scan depot', 'Stock', 'Depots', 'Suivi colis']
                : ['Pilotage global', 'Utilisateurs', 'Workflow', 'Integrations'],
            'driver' => ['Runsheets', 'Livraison', 'Commission', 'Depots'],
            'shipper' => ['Commandes', 'Depots attribues', 'Tarification', 'Contact'],
            'hr' => $role === 'financier'
                ? ['Paiement', 'Rapprochement', 'Historique', 'Exports']
                : ['RH', 'Conges', 'Contrats', 'Documents'],
            default => ['Compte', 'Historique', 'Notifications', 'Securite'],
        };
    }

    private function isDriverRole(User $user): bool
    {
        return RoleCatalog::isPortalRole((string) $user->role, 'driver');
    }
}
