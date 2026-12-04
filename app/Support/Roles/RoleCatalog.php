<?php

namespace App\Support\Roles;

use App\Services\Settings\AppSettingsService;
use Illuminate\Support\Str;

class RoleCatalog
{
    public static function defaults(): array
    {
        $allAdminScopes = [
            'dashboard',
            'network',
            'orders',
            'depots',
            'stock',
            'attendance',
            'runsheets',
            'returns',
            'payments',
            'staff',
            'drivers',
            'shippers',
            'integrations',
            'transfers',
            'settings',
            'notifications',
        ];

        return [
            'admin' => [
                'key' => 'admin',
                'label' => 'Administrateur',
                'portal' => 'admin',
                'color' => '#ef4444',
                'icon' => 'ti ti-user-shield',
                'is_system' => true,
                'manages_depots' => false,
                'default_scopes' => $allAdminScopes,
                'mandatory_scopes' => [],
                'available_for_registration' => true,
            ],
            'super_admin' => [
                'key' => 'super_admin',
                'label' => 'Super Admin',
                'portal' => 'admin',
                'color' => '#b91c1c',
                'icon' => 'ti ti-crown',
                'is_system' => true,
                'manages_depots' => false,
                'default_scopes' => $allAdminScopes,
                'mandatory_scopes' => [],
                'available_for_registration' => true,
            ],
            'agent_stock' => [
                'key' => 'agent_stock',
                'label' => 'Agent de stock',
                'portal' => 'admin',
                'color' => '#8b5cf6',
                'icon' => 'ti ti-package',
                'is_system' => true,
                'manages_depots' => true,
                'default_scopes' => ['dashboard', 'depots', 'stock', 'transfers', 'returns', 'notifications'],
                'mandatory_scopes' => ['depots', 'stock', 'transfers', 'notifications'],
                'available_for_registration' => true,
            ],
            'chef_stock' => [
                'key' => 'chef_stock',
                'label' => 'Responsable depot',
                'portal' => 'admin',
                'color' => '#4f46e5',
                'icon' => 'ti ti-building-warehouse',
                'is_system' => true,
                'manages_depots' => true,
                'default_scopes' => ['dashboard', 'orders', 'depots', 'stock', 'attendance', 'runsheets', 'transfers', 'returns', 'cash', 'notifications', 'drivers', 'staff'],
                'mandatory_scopes' => ['dashboard', 'depots', 'stock', 'attendance', 'transfers', 'cash', 'notifications'],
                'available_for_registration' => true,
            ],
            'service_client' => [
                'key' => 'service_client',
                'label' => 'Service client',
                'portal' => 'admin',
                'color' => '#d97706',
                'icon' => 'ti ti-headset',
                'is_system' => true,
                'manages_depots' => false,
                'default_scopes' => ['dashboard', 'orders', 'returns', 'shippers', 'notifications'],
                'mandatory_scopes' => [],
                'available_for_registration' => true,
            ],
            'manager' => [
                'key' => 'manager',
                'label' => 'Manager',
                'portal' => 'admin',
                'color' => '#2563eb',
                'icon' => 'ti ti-briefcase',
                'is_system' => true,
                'manages_depots' => false,
                'default_scopes' => ['dashboard', 'orders', 'notifications'],
                'mandatory_scopes' => [],
                'available_for_registration' => true,
            ],
            'rh' => [
                'key' => 'rh',
                'label' => 'Ressources humaines',
                'portal' => 'hr',
                'color' => '#2563eb',
                'icon' => 'ti ti-users-group',
                'is_system' => true,
                'manages_depots' => false,
                'default_scopes' => [],
                'mandatory_scopes' => [],
                'available_for_registration' => true,
            ],
            'financier' => [
                'key' => 'financier',
                'label' => 'Financier',
                'portal' => 'hr',
                'color' => '#f97316',
                'icon' => 'ti ti-cash-banknote',
                'is_system' => true,
                'manages_depots' => false,
                'default_scopes' => [],
                'mandatory_scopes' => [],
                'available_for_registration' => true,
            ],
            'livreur' => [
                'key' => 'livreur',
                'label' => 'Livreur',
                'portal' => 'driver',
                'color' => '#65a30d',
                'icon' => 'ti ti-bike',
                'is_system' => true,
                'manages_depots' => false,
                'default_scopes' => [],
                'mandatory_scopes' => [],
                'available_for_registration' => true,
            ],
            'livreur_prive' => [
                'key' => 'livreur_prive',
                'label' => 'Livreur prive',
                'portal' => 'driver',
                'color' => '#14b8a6',
                'icon' => 'ti ti-scooter-electric',
                'is_system' => true,
                'manages_depots' => false,
                'default_scopes' => [],
                'mandatory_scopes' => [],
                'available_for_registration' => true,
            ],
            'driver' => [
                'key' => 'driver',
                'label' => 'Livreur systeme',
                'portal' => 'driver',
                'color' => '#0f766e',
                'icon' => 'ti ti-truck-delivery',
                'is_system' => true,
                'manages_depots' => false,
                'default_scopes' => [],
                'mandatory_scopes' => [],
                'available_for_registration' => true,
            ],
            'expediteur' => [
                'key' => 'expediteur',
                'label' => 'Expediteur',
                'portal' => 'shipper',
                'color' => '#ea580c',
                'icon' => 'ti ti-building-store',
                'is_system' => true,
                'manages_depots' => false,
                'default_scopes' => [],
                'mandatory_scopes' => [],
                'available_for_registration' => true,
            ],
            'shipper' => [
                'key' => 'shipper',
                'label' => 'Expediteur (shipper)',
                'portal' => 'shipper',
                'color' => '#c2410c',
                'icon' => 'ti ti-building-store',
                'is_system' => true,
                'manages_depots' => false,
                'default_scopes' => [],
                'mandatory_scopes' => [],
                'available_for_registration' => true,
            ],
            'commercial' => [
                'key' => 'commercial',
                'label' => 'Commercial',
                'portal' => 'commercial',
                'color' => '#6366f1',
                'icon' => 'ti ti-briefcase',
                'is_system' => true,
                'manages_depots' => false,
                'default_scopes' => [],
                'mandatory_scopes' => [],
                'available_for_registration' => false,
            ],
            'magasinier' => [
                'key' => 'magasinier',
                'label' => 'Magasinier',
                'portal' => 'admin',
                'color' => '#0891b2',
                'icon' => 'ti ti-forklift',
                'is_system' => true,
                'manages_depots' => true,
                'default_scopes' => ['dashboard', 'depots', 'stock', 'runsheets', 'transfers', 'returns', 'cash', 'notifications'],
                'mandatory_scopes' => ['dashboard', 'depots', 'stock', 'runsheets', 'transfers', 'cash', 'notifications'],
                'available_for_registration' => true,
            ],
        ];
    }

    public static function all(): array
    {
        try {
            return app(AppSettingsService::class)->roleCatalog();
        } catch (\Throwable) {
            return self::defaults();
        }
    }

    public static function values(): array
    {
        return array_keys(self::all());
    }

    public static function meta(?string $role): ?array
    {
        $key = trim((string) $role);

        return self::all()[$key] ?? null;
    }

    public static function label(?string $role): string
    {
        $meta = self::meta($role);

        if ($meta !== null) {
            return (string) ($meta['label'] ?? $role);
        }

        return Str::headline((string) $role ?: 'utilisateur');
    }

    public static function portal(?string $role): ?string
    {
        return self::meta($role)['portal'] ?? null;
    }

    public static function valuesForPortal(string $portal): array
    {
        return collect(self::all())
            ->filter(fn (array $meta) => ($meta['portal'] ?? null) === $portal)
            ->keys()
            ->values()
            ->all();
    }

    public static function defaultScopesForRole(string $role): array
    {
        return array_values(array_unique(self::meta($role)['default_scopes'] ?? []));
    }

    public static function mandatoryScopesForRole(string $role): array
    {
        return array_values(array_unique(self::meta($role)['mandatory_scopes'] ?? []));
    }

    public static function managesDepots(string $role): bool
    {
        return (bool) (self::meta($role)['manages_depots'] ?? false);
    }

    public static function adminPortalValues(): array
    {
        return self::valuesForPortal('admin');
    }

    public static function hrPortalValues(): array
    {
        return self::valuesForPortal('hr');
    }

    public static function driverPortalValues(): array
    {
        return self::valuesForPortal('driver');
    }

    public static function shipperPortalValues(): array
    {
        return self::valuesForPortal('shipper');
    }

    public static function isPortalRole(?string $role, string $portal): bool
    {
        return self::portal($role) === $portal;
    }

    public static function canUseAdminScopes(?string $role): bool
    {
        return self::portal($role) === 'admin';
    }

    public static function creatableRoles(): array
    {
        return collect(self::all())
            ->filter(fn (array $meta) => (bool) ($meta['available_for_registration'] ?? true))
            ->all();
    }
}
