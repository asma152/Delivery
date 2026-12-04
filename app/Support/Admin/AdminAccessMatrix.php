<?php

namespace App\Support\Admin;

class AdminAccessMatrix
{
    public static function allScopes(): array
    {
        return [
            'dashboard',
            'orders',
            'depots',
            'stock',
            'transfers',
            'attendance',
            'runsheets',
            'returns',
            'payments',
            'drivers',
            'shippers',
            'staff',
            'settings',
            'integrations',
            'notifications',
            'cash',
            'izo_network',
            'api_management',
        ];
    }

    public static function scopesForRouteName(?string $routeName): array
    {
        if (!$routeName) {
            return [];
        }

        return match (true) {
            // ── Tableau de bord ────────────────────────────────────────────
            str_starts_with($routeName, 'admin.dashboard'),
            str_starts_with($routeName, 'admin.depot-dashboard') => ['dashboard'],

            // ── Commandes ─────────────────────────────────────────────────
            str_starts_with($routeName, 'admin.orders.') => ['orders'],

            // ── Scan réception & retours (espace dépôt) ───────────────────
            // Accessible avec stock OU depots OU returns
            // (magasinier, agent_stock, chef_stock peuvent tous scanner)
            str_starts_with($routeName, 'admin.depot.scan-reception'),
            str_starts_with($routeName, 'admin.depot.returns-driver-scan') => ['stock', 'depots', 'returns'],

            // ── Présences dépôt ────────────────────────────────────────────
            // Accessible avec attendance OU depots
            str_starts_with($routeName, 'admin.depot-attendance.') => ['attendance', 'depots'],

            // ── Dépôts (gestion admin) ─────────────────────────────────────
            str_starts_with($routeName, 'admin.depots.'),
            str_starts_with($routeName, 'admin.depot.') => ['depots'],

            // ── Stock ─────────────────────────────────────────────────────
            str_starts_with($routeName, 'admin.stock.') => ['stock'],

            // ── Transferts ────────────────────────────────────────────────
            str_starts_with($routeName, 'admin.transfers.') => ['transfers'],

            // ── Runsheets ─────────────────────────────────────────────────
            str_starts_with($routeName, 'admin.runsheets.') => ['runsheets'],

            // ── Retours ───────────────────────────────────────────────────
            str_starts_with($routeName, 'admin.returns.') => ['returns'],

            // ── Paiements ─────────────────────────────────────────────────
            str_starts_with($routeName, 'admin.payments.') => ['payments'],

            // ── Livreurs ──────────────────────────────────────────────────
            str_starts_with($routeName, 'admin.drivers.') => ['drivers'],

            // ── Expéditeurs ───────────────────────────────────────────────
            str_starts_with($routeName, 'admin.shippers.') => ['shippers'],

            // ── Personnel ─────────────────────────────────────────────────
            str_starts_with($routeName, 'admin.staff.') => ['staff'],

            // ── Paramètres ────────────────────────────────────────────────
            str_starts_with($routeName, 'admin.settings.') => ['settings'],

            // ── Intégrations ──────────────────────────────────────────────
            str_starts_with($routeName, 'admin.integrations.') => ['integrations'],

            // ── Notifications ─────────────────────────────────────────────
            str_starts_with($routeName, 'admin.notifications.') => ['notifications'],

            // ── Caisse ────────────────────────────────────────────────────
            // Accepte 'cash' ET 'caisse' (ancien nom — rétrocompatibilité comptes anciens)
            str_starts_with($routeName, 'admin.cash.') => ['cash', 'caisse'],

            // ── Réseau Wassili ────────────────────────────────────────────────
            str_starts_with($routeName, 'admin.izo-network.') => ['izo_network'],

            // ── API ───────────────────────────────────────────────────────
            str_starts_with($routeName, 'admin.api.') => ['api_management'],

            default => [],
        };
    }

    /**
     * Délègue à RoleCatalog — source unique de vérité pour les scopes par rôle.
     */
    public static function defaultScopesForRole(string $role): array
    {
        return \App\Support\Roles\RoleCatalog::defaultScopesForRole($role);
    }

    /**
     * Délègue à RoleCatalog — source unique de vérité.
     */
    public static function mandatoryScopesForRole(string $role): array
    {
        return \App\Support\Roles\RoleCatalog::mandatoryScopesForRole($role);
    }

    /**
     * Retourne la définition complète (label, description, icône, couleur)
     * de chaque scope disponible — utilisé dans les formulaires staff.
     */
    public static function definitions(): array
    {
        return [
            'dashboard' => [
                'key'         => 'dashboard',
                'label'       => 'Tableau de bord',
                'description' => 'Accès au tableau de bord principal et statistiques générales',
                'icon'        => 'ti ti-layout-dashboard',
                'color'       => '#4f46e5',
            ],
            'orders' => [
                'key'         => 'orders',
                'label'       => 'Commandes',
                'description' => 'Consulter, créer et gérer les commandes et colis',
                'icon'        => 'ti ti-package',
                'color'       => '#0891b2',
            ],
            'depots' => [
                'key'         => 'depots',
                'label'       => 'Dépôts',
                'description' => 'Gérer les dépôts, réceptions et stocks par dépôt',
                'icon'        => 'ti ti-building-warehouse',
                'color'       => '#7c3aed',
            ],
            'stock' => [
                'key'         => 'stock',
                'label'       => 'Stock',
                'description' => 'Gestion des stocks, scans de réception et règles de stock',
                'icon'        => 'ti ti-box',
                'color'       => '#0f766e',
            ],
            'transfers' => [
                'key'         => 'transfers',
                'label'       => 'Transferts',
                'description' => 'Manifestes, chargements et transferts inter-dépôts',
                'icon'        => 'ti ti-truck',
                'color'       => '#b45309',
            ],
            'attendance' => [
                'key'         => 'attendance',
                'label'       => 'Présences',
                'description' => 'Suivi des présences et pointages du personnel dépôt',
                'icon'        => 'ti ti-clock-check',
                'color'       => '#0369a1',
            ],
            'runsheets' => [
                'key'         => 'runsheets',
                'label'       => 'Runsheets',
                'description' => 'Créer et gérer les feuilles de route livreurs',
                'icon'        => 'ti ti-bike',
                'color'       => '#65a30d',
            ],
            'returns' => [
                'key'         => 'returns',
                'label'       => 'Retours',
                'description' => 'Gérer les retours colis et opérations de retour',
                'icon'        => 'ti ti-package-import',
                'color'       => '#dc2626',
            ],
            'payments' => [
                'key'         => 'payments',
                'label'       => 'Paiements',
                'description' => 'Consulter et gérer les paiements expéditeurs et livreurs',
                'icon'        => 'ti ti-cash',
                'color'       => '#059669',
            ],
            'drivers' => [
                'key'         => 'drivers',
                'label'       => 'Livreurs',
                'description' => 'Gérer les profils livreurs, documents et commissions',
                'icon'        => 'ti ti-scooter-electric',
                'color'       => '#0891b2',
            ],
            'shippers' => [
                'key'         => 'shippers',
                'label'       => 'Expéditeurs',
                'description' => 'Gérer les comptes expéditeurs et leurs tarifications',
                'icon'        => 'ti ti-building-store',
                'color'       => '#ea580c',
            ],
            'staff' => [
                'key'         => 'staff',
                'label'       => 'Personnel',
                'description' => 'Créer et gérer les comptes du personnel interne',
                'icon'        => 'ti ti-users',
                'color'       => '#7c3aed',
            ],
            'settings' => [
                'key'         => 'settings',
                'label'       => 'Paramètres',
                'description' => 'Configurer les paramètres de la plateforme',
                'icon'        => 'ti ti-settings',
                'color'       => '#475569',
            ],
            'integrations' => [
                'key'         => 'integrations',
                'label'       => 'Intégrations',
                'description' => 'Gérer les intégrations et connecteurs tiers',
                'icon'        => 'ti ti-plug-connected',
                'color'       => '#6366f1',
            ],
            'notifications' => [
                'key'         => 'notifications',
                'label'       => 'Notifications',
                'description' => 'Recevoir et consulter les notifications système',
                'icon'        => 'ti ti-bell',
                'color'       => '#d97706',
            ],
            'cash' => [
                'key'         => 'cash',
                'label'       => 'Caisse',
                'description' => 'Gérer la caisse dépôt, entrées et sorties cash',
                'icon'        => 'ti ti-cash-register',
                'color'       => '#15803d',
            ],
            'izo_network' => [
                'key'         => 'izo_network',
                'label'       => 'Réseau Wassili',
                'description' => 'Accès au réseau Wassili et posts internes',
                'icon'        => 'ti ti-network',
                'color'       => '#2563eb',
            ],
            'api_management' => [
                'key'         => 'api_management',
                'label'       => 'API Management',
                'description' => 'Gérer les clés API et accès programmatiques',
                'icon'        => 'ti ti-api',
                'color'       => '#7c3aed',
            ],
        ];
    }
}