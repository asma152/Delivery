<?php

namespace App\Services\Staff;

use App\Models\Depot;
use App\Models\User;
use App\Support\Admin\AdminAccessMatrix;
use App\Support\Roles\RoleCatalog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class StaffService
{
    public function indexData(string $search = '', string $portal = ''): array
    {
        return [
            'staffMembers' => $this->staffMembers($search, $portal),
            'stats' => [
                'total'     => User::query()->whereIn('role', $this->roles())->count(),
                'active'    => User::query()->whereIn('role', $this->roles())->where('status', 'active')->count(),
                'inactive'  => User::query()->whereIn('role', $this->roles())->where('status', 'inactive')->count(),
                'suspended' => User::query()->whereIn('role', $this->roles())->where('status', 'suspended')->count(),
            ],
            'filters' => ['search' => $search, 'portal' => $portal],
            'roleOptions' => $this->roleOptions(),
            'depotOptions' => Depot::query()
                ->active()
                ->orderBy('code')
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'region']),
            'employeeGroups' => $this->employeeGroups(),
            'statusOptions' => [
                ['value' => 'active', 'label' => 'Actif'],
                ['value' => 'inactive', 'label' => 'Inactif'],
                ['value' => 'suspended', 'label' => 'Suspendu'],
            ],
            'accessDefinitions' => AdminAccessMatrix::definitions(),
            'roleDefaultScopesMap' => collect(RoleCatalog::values())
                ->mapWithKeys(fn (string $role) => [
                    $role => AdminAccessMatrix::defaultScopesForRole($role)
                ])
                ->all(),
            'managedDepotRoles' => collect($this->roleOptions())
                ->filter(fn (array $role) => $role['manages_depots'])
                ->pluck('value')
                ->values()
                ->all(),
        ];
    }

    public function create(array $validated): User
    {
        return DB::transaction(function () use ($validated) {
            $staff = new User();
            $this->fillStaff($staff, $validated);
            $staff->created_by = auth()->id();
            $staff->email_verified_at = now();
            $staff->password           = Hash::make($validated['password']);
            $staff->password_plain_enc = Crypt::encryptString($validated['password']);
            $staff->save();
            $this->syncCinDocument($staff, $validated['cin_document'] ?? null);
            $this->syncManagedDepots($staff, $validated);

            return $staff;
        });
    }

    public function update(User $staff, array $validated): bool
    {
        if (!$this->isStaff($staff)) {
            return false;
        }

        DB::transaction(function () use ($staff, $validated) {
            $this->fillStaff($staff, $validated);

            if (!empty($validated['password'])) {
                $staff->password           = Hash::make($validated['password']);
                $staff->password_plain_enc = Crypt::encryptString($validated['password']);
            }

            $staff->save();
            $this->syncCinDocument($staff, $validated['cin_document'] ?? null);
            $this->syncManagedDepots($staff, $validated);
        });

        return true;
    }

    public function setStatus(User $staff, string $status): bool
    {
        if (!$this->isStaff($staff)) {
            return false;
        }

        if ((int) $staff->id === (int) auth()->id()) {
            throw new RuntimeException('Vous ne pouvez pas desactiver votre propre compte depuis cette interface.');
        }

        $staff->status = $status;
        $this->applyStatusDates($staff);
        $staff->save();

        return true;
    }

    /**
     * Génère un nouveau mot de passe temporaire pour le compte, le hash et le sauvegarde.
     * Retourne le mot de passe en clair pour que l'admin puisse le communiquer.
     * NOTE : les mots de passe Laravel sont en bcrypt, impossible de récupérer l'original.
     *
     * @return array{name: string, email: string, plain: string}
     */
    public function resetPassword(User $staff): array
    {
        if (!$this->isStaff($staff)) {
            throw new RuntimeException("Cet utilisateur n'est pas un personnel interne.");
        }

        if ((int) $staff->id === (int) auth()->id()) {
            throw new RuntimeException('Vous ne pouvez pas réinitialiser votre propre mot de passe depuis cette interface.');
        }

        // Génère un mot de passe lisible : Wassili@ + 4 lettres mixtes + 4 chiffres
        $plain = 'Wassili@' . $this->randomStr(4) . random_int(1000, 9999);

        $staff->password           = Hash::make($plain);
        $staff->password_plain_enc = Crypt::encryptString($plain);
        $staff->save();

        return [
            'name'  => (string) $staff->name,
            'email' => (string) $staff->email,
            'plain' => $plain,
        ];
    }

    private function randomStr(int $length): string
    {
        $chars  = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ';
        $result = '';
        for ($i = 0; $i < $length; $i++) {
            $result .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $result;
    }

    public function revokeAccess(User $staff): bool
    {
        if (
            !$this->isStaff($staff)
            || in_array((string) $staff->role, ['admin', 'super_admin'], true)
            || !RoleCatalog::canUseAdminScopes((string) $staff->role)
        ) {
            return false;
        }

        if ((int) $staff->id === (int) auth()->id()) {
            throw new RuntimeException('Vous ne pouvez pas retirer vos propres acces depuis cette interface.');
        }

        $staff->access_scopes = [];
        $staff->save();

        return true;
    }

    public function roleOptions(): array
    {
        return collect(RoleCatalog::all())
            ->map(function (array $role, string $key) {
                return [
                    'value' => $key,
                    'label' => $role['label'],
                    'portal' => $role['portal'],
                    'manages_depots' => (bool) ($role['manages_depots'] ?? false),
                    'can_use_admin_scopes' => RoleCatalog::canUseAdminScopes($key),
                    'color' => $role['color'] ?? '#4f46e5',
                ];
            })
            ->sortBy('label')
            ->values()
            ->all();
    }

    public function isStaff(User $user): bool
    {
        return in_array((string) $user->role, RoleCatalog::values(), true);
    }

    private function staffMembers(string $search, string $portal = ''): LengthAwarePaginator
    {
        // Utilise tous les rôles — inclut les défauts système même si le cache est périmé
        $allRoles = array_unique(array_merge(
            $this->roles(),
            array_keys(RoleCatalog::defaults())
        ));

        $query = User::query()
            ->with(['createdBy:id,name', 'depots:id,name,code'])
            ->whereIn('role', $allRoles);

        // Filtre par portail si fourni
        if ($portal !== '') {
            $portalRoles = RoleCatalog::valuesForPortal($portal);
            if (!empty($portalRoles)) {
                $query->whereIn('role', $portalRoles);
            }
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%')
                    ->orWhere('role', 'like', '%' . $search . '%');
            });
        }

        return $query
            ->orderBy('role')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();
    }

    private function fillStaff(User $staff, array $validated): void
    {
        $role = (string) $validated['role'];

        $staff->name = $validated['name'];
        $staff->email = $validated['email'];
        $staff->phone = $validated['phone'] ?? null;
        $staff->cin = $validated['cin'] ?? null;
        $staff->role = $role;
        $staff->status = $validated['status'];

        if (RoleCatalog::canUseAdminScopes($role)) {
            $selectedScopes = in_array($role, ['admin', 'super_admin'], true)
                ? AdminAccessMatrix::allScopes()
                : array_values($validated['access_scopes'] ?? AdminAccessMatrix::defaultScopesForRole($role));

            $staff->access_scopes = in_array($role, ['admin', 'super_admin'], true)
                ? $selectedScopes
                : collect($selectedScopes)
                    ->merge(AdminAccessMatrix::mandatoryScopesForRole($role))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
        } else {
            $staff->access_scopes = [];
        }

        $this->applyStatusDates($staff);
    }

    private function syncManagedDepots(User $staff, array $validated): void
    {
        $selectedDepotIds = RoleCatalog::managesDepots((string) ($validated['role'] ?? ''))
            ? collect($validated['depot_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique()
                ->values()
                ->all()
            : [];

        $previousResponsibleDepotIds = Depot::query()
            ->where('responsible_user_id', $staff->id)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($selectedDepotIds === []) {
            Depot::query()
                ->where('responsible_user_id', $staff->id)
                ->update(['responsible_user_id' => null]);

            $staff->depots()->sync([]);

            return;
        }

        $selectedDepots = Depot::query()
            ->whereIn('id', $selectedDepotIds)
            ->get();

        foreach ($selectedDepots as $depot) {
            $previousResponsibleId = (int) ($depot->responsible_user_id ?? 0);

            $depot->forceFill([
                'responsible_user_id' => $staff->id,
                'responsible_name' => $staff->name,
                'responsible_email' => $staff->email,
                'responsible_phone' => $staff->phone,
            ])->save();

            if ($previousResponsibleId > 0 && $previousResponsibleId !== (int) $staff->id) {
                DB::table('depot_user')
                    ->where('depot_id', $depot->id)
                    ->where('user_id', $previousResponsibleId)
                    ->delete();
            }
        }

        Depot::query()
            ->where('responsible_user_id', $staff->id)
            ->whereNotIn('id', $selectedDepotIds)
            ->update(['responsible_user_id' => null]);

        $staff->depots()->sync($selectedDepotIds);

        $detachedDepotIds = collect($previousResponsibleDepotIds)
            ->diff($selectedDepotIds)
            ->values()
            ->all();

        if ($detachedDepotIds !== []) {
            DB::table('depot_user')
                ->where('user_id', $staff->id)
                ->whereIn('depot_id', $detachedDepotIds)
                ->delete();
        }
    }

    private function roles(): array
    {
        return RoleCatalog::values();
    }

    private function employeeGroups(): array
    {
        $employees = User::query()
            ->with(['depots:id,name,code'])
            ->whereIn('role', $this->roles())
            ->orderBy('name')
            ->get();

        $rolesMeta = RoleCatalog::all();

        // Ordre d'affichage souhaité
        $orderedRoles = [
            'super_admin', 'admin', 'manager', 'service_client', 'commercial',
            'chef_stock', 'magasinier', 'agent_stock',
            'rh', 'financier',
            'livreur', 'livreur_prive', 'driver',
            'expediteur', 'shipper',
        ];

        $groups = [];

        // Ajouter d'abord les rôles dans l'ordre défini
        foreach ($orderedRoles as $roleKey) {
            if (!isset($rolesMeta[$roleKey])) continue;

            $roleUsers = $employees
                ->filter(fn (User $u) => (string) $u->role === $roleKey)
                ->values();

            $groups[$roleKey] = [
                'key'         => $roleKey,
                'label'       => $rolesMeta[$roleKey]['label'],
                'portal'      => $rolesMeta[$roleKey]['portal'] ?? 'admin',
                'color'       => $rolesMeta[$roleKey]['color'] ?? '#4f46e5',
                'icon'        => $rolesMeta[$roleKey]['icon'] ?? 'ti ti-user',
                'users'       => $roleUsers,
                'count'       => $roleUsers->count(),
            ];
        }

        // Ajouter les rôles restants non listés (rôles custom créés)
        foreach ($rolesMeta as $roleKey => $roleMeta) {
            if (isset($groups[$roleKey])) continue;

            $roleUsers = $employees
                ->filter(fn (User $u) => (string) $u->role === $roleKey)
                ->values();

            $groups[$roleKey] = [
                'key'         => $roleKey,
                'label'       => $roleMeta['label'],
                'portal'      => $roleMeta['portal'] ?? 'admin',
                'color'       => $roleMeta['color'] ?? '#4f46e5',
                'icon'        => $roleMeta['icon'] ?? 'ti ti-user',
                'users'       => $roleUsers,
                'count'       => $roleUsers->count(),
            ];
        }

        return $groups;
    }

    private function syncCinDocument(User $staff, ?UploadedFile $file): void
    {
        if (!$file instanceof UploadedFile) {
            return;
        }

        if ($staff->cin_document_path) {
            Storage::disk('public')->delete($staff->cin_document_path);
        }

        $staff->cin_document_path = $file->store('staff/' . $staff->id . '/cin', 'public');
        $staff->save();
    }

    private function applyStatusDates(User $staff): void
    {
        if ($staff->status === 'active') {
            $staff->activated_at = $staff->activated_at ?? now();
            $staff->deactivated_at = null;
            $staff->suspended_at = null;

            return;
        }

        if ($staff->status === 'suspended') {
            $staff->suspended_at = $staff->suspended_at ?? now();
            $staff->deactivated_at = $staff->deactivated_at ?? now();

            return;
        }

        $staff->deactivated_at = $staff->deactivated_at ?? now();
        $staff->suspended_at = null;
    }
}
