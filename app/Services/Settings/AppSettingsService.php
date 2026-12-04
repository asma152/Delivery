<?php

namespace App\Services\Settings;

use App\Models\AppSetting;
use App\Models\AdminNotification;
use App\Models\IzoNetworkPost;
use App\Models\StockRule;
use App\Models\User;
use App\Services\Integrations\IntegrationCatalogService;
use App\Support\Admin\AdminAccessMatrix;
use App\Support\Roles\RoleCatalog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class AppSettingsService
{
    private const SETTINGS_CACHE_KEY = 'app-settings:payload:wassili-route';

    private ?array $cache = null;
    private ?bool $tableExists = null;

    public function defaults(): array
    {
        return [
            'company_name' => 'Wassili Route',
            'support_phone' => null,
            'support_email' => null,
            'logo_path' => null,
            'label_title' => 'BON DE LIVRAISON',
            'label_footer' => 'Wassili Route - Document logistique genere depuis la plateforme admin.',
            'integration_trigger_cities' => [],
            'integration_default_send_statuses' => [IntegrationCatalogService::STATUS_IN_DEPOT],
            'integration_default_send_payment_statuses' => [IntegrationCatalogService::PAYMENT_UNPAID],
            'integration_default_receive_statuses' => [IntegrationCatalogService::STATUS_INTER_RETURN],
            'integration_default_payment_statuses' => [IntegrationCatalogService::PAYMENT_UNPAID],
            'integration_requires_barcode' => true,
            'integration_operation_rules' => $this->defaultIntegrationOperationRules(),
            'role_catalog' => $this->defaultRoleCatalog(),
        ];
    }

    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $defaults = $this->defaults();

        if (!$this->tableExists()) {
            return $this->cache = $defaults;
        }

        try {
            return $this->cache = $this->cacheStore()->rememberForever(self::SETTINGS_CACHE_KEY, function () use ($defaults) {
                $record = AppSetting::query()->firstOrCreate([], $defaults);

                return array_merge($defaults, $record->only(array_keys($defaults)));
            });
        } catch (Throwable) {
            return $this->cache = $defaults;
        }
    }

    public function viewData(): array
    {
        $settings = $this->all();
        $settings['logo_url'] = $settings['logo_path']
            ? asset('storage/' . $settings['logo_path'])
            : asset('images/wassiliroute-logo.png');

        return $settings;
    }

    public function integrationDefaults(): array
    {
        return [
            'trigger_cities' => $this->all()['integration_trigger_cities'] ?? [],
            'send_allowed_statuses' => $this->all()['integration_default_send_statuses'] ?? [IntegrationCatalogService::STATUS_IN_DEPOT],
            'send_allowed_payment_statuses' => $this->all()['integration_default_send_payment_statuses'] ?? [IntegrationCatalogService::PAYMENT_UNPAID],
            'receive_allowed_statuses' => $this->all()['integration_default_receive_statuses'] ?? [IntegrationCatalogService::STATUS_INTER_RETURN],
            'payment_allowed_statuses' => $this->all()['integration_default_payment_statuses'] ?? [IntegrationCatalogService::PAYMENT_UNPAID],
            'requires_barcode' => (bool) ($this->all()['integration_requires_barcode'] ?? true),
        ];
    }

    public function integrationOperationRules(): array
    {
        $settings = $this->all();

        return $this->normalizeIntegrationOperationRules(
            $settings['integration_operation_rules'] ?? []
        );
    }

    public function roleCatalog(): array
    {
        return $this->normalizeRoleCatalog(
            $this->all()['role_catalog'] ?? []
        );
    }

    public function newIntegrationPayload(): array
    {
        $defaults = $this->integrationDefaults();

        return [
            'status' => 'active',
            'trigger_cities' => $defaults['trigger_cities'],
            'send_allowed_statuses' => $defaults['send_allowed_statuses'],
            'send_allowed_payment_statuses' => $defaults['send_allowed_payment_statuses'],
            'receive_allowed_statuses' => $defaults['receive_allowed_statuses'],
            'payment_allowed_statuses' => $defaults['payment_allowed_statuses'],
            'requires_barcode' => $defaults['requires_barcode'],
        ];
    }

    public function updateBranding(array $validated, ?UploadedFile $logo = null): void
    {
        if (!$this->tableExists()) {
            return;
        }

        $record = AppSetting::query()->firstOrCreate([], $this->defaults());
        $payload = [
            'company_name' => trim((string) $validated['company_name']),
            'support_phone' => $this->nullableString($validated['support_phone'] ?? null),
            'support_email' => $this->nullableString($validated['support_email'] ?? null),
            'label_title' => $this->nullableString($validated['label_title'] ?? null) ?: 'BON DE LIVRAISON',
            'label_footer' => $this->nullableString($validated['label_footer'] ?? null)
                ?: 'Wassili Route - Document logistique genere depuis la plateforme admin.',
        ];

        if (($validated['remove_logo'] ?? false) && $record->logo_path) {
            Storage::disk('public')->delete($record->logo_path);
            $payload['logo_path'] = null;
        }

        if ($logo !== null) {
            if ($record->logo_path) {
                Storage::disk('public')->delete($record->logo_path);
            }

            $payload['logo_path'] = $logo->store('branding', 'public');
        }

        $record->update($payload);
        $this->flushCache();
    }

    public function updateWorkflow(array $validated): void
    {
        if (!$this->tableExists()) {
            return;
        }

        $record = AppSetting::query()->firstOrCreate([], $this->defaults());
        $sendStatuses = $this->lines($validated['integration_default_send_statuses'] ?? null)
            ?: [IntegrationCatalogService::STATUS_IN_DEPOT];
        $sendPaymentStatuses = $this->lines($validated['integration_default_send_payment_statuses'] ?? null)
            ?: [IntegrationCatalogService::PAYMENT_UNPAID];
        $receiveStatuses = $this->lines($validated['integration_default_receive_statuses'] ?? null)
            ?: [IntegrationCatalogService::STATUS_INTER_RETURN];
        $paymentStatuses = $this->lines($validated['integration_default_payment_statuses'] ?? null)
            ?: [IntegrationCatalogService::PAYMENT_UNPAID];
        $requiresBarcode = (bool) ($validated['integration_requires_barcode'] ?? false);
        $rules = $this->normalizeIntegrationOperationRules($record->integration_operation_rules ?? []);

        $rules['send']['allowed_statuses'] = $sendStatuses;
        $rules['send']['allowed_payment_statuses'] = $sendPaymentStatuses;
        $rules['receive']['allowed_statuses'] = $receiveStatuses;
        $rules['payment']['allowed_payment_statuses'] = $paymentStatuses;

        foreach (array_keys($rules) as $ruleKey) {
            $rules[$ruleKey]['requires_barcode'] = $requiresBarcode;
        }

        $record->update([
            'integration_trigger_cities' => $this->lines($validated['integration_trigger_cities'] ?? null),
            'integration_default_send_statuses' => $sendStatuses,
            'integration_default_send_payment_statuses' => $sendPaymentStatuses,
            'integration_default_receive_statuses' => $receiveStatuses,
            'integration_default_payment_statuses' => $paymentStatuses,
            'integration_requires_barcode' => $requiresBarcode,
            'integration_operation_rules' => $rules,
        ]);

        $this->flushCache();
    }

    public function updateIntegrationOperationRule(string $ruleKey, array $validated): void
    {
        if (!$this->tableExists()) {
            return;
        }

        $record = AppSetting::query()->firstOrCreate([], $this->defaults());
        $rules = $this->normalizeIntegrationOperationRules($record->integration_operation_rules ?? []);

        if (!array_key_exists($ruleKey, $rules)) {
            return;
        }

        $allowedStatuses = $this->lines($validated['allowed_statuses'] ?? []);
        $allowedPaymentStatuses = $this->lines($validated['allowed_payment_statuses'] ?? []);
        $requiresBarcode = (bool) ($validated['requires_barcode'] ?? false);

        $rules[$ruleKey] = array_merge($rules[$ruleKey], [
            'name' => trim((string) ($validated['name'] ?? $rules[$ruleKey]['name'])),
            'icon' => trim((string) ($validated['icon'] ?? $rules[$ruleKey]['icon'])),
            'description' => trim((string) ($validated['description'] ?? $rules[$ruleKey]['description'])),
            'type' => trim((string) ($validated['type'] ?? $rules[$ruleKey]['type'])),
            'is_active' => (bool) ($validated['is_active'] ?? false),
            'view_roles' => array_values(array_unique($this->lines($validated['view_roles'] ?? []))),
            'execute_roles' => array_values(array_unique($this->lines($validated['execute_roles'] ?? []))),
            'allowed_statuses' => $allowedStatuses,
            'allowed_payment_statuses' => $allowedPaymentStatuses,
            'integration_tracking' => (bool) ($validated['integration_tracking'] ?? false),
            'requires_barcode' => $requiresBarcode,
            'effect_order_status' => $this->nullableString($validated['effect_order_status'] ?? null),
            'effect_payment_status' => $this->nullableString($validated['effect_payment_status'] ?? null),
        ]);

        foreach (array_keys($rules) as $key) {
            $rules[$key]['requires_barcode'] = $requiresBarcode;
        }

        $payload = [
            'integration_operation_rules' => $rules,
            'integration_requires_barcode' => $requiresBarcode,
        ];

        if ($ruleKey === 'send') {
            $payload['integration_default_send_statuses'] = $allowedStatuses ?: [IntegrationCatalogService::STATUS_IN_DEPOT];
            $payload['integration_default_send_payment_statuses'] = $allowedPaymentStatuses ?: [IntegrationCatalogService::PAYMENT_UNPAID];
        }

        if ($ruleKey === 'receive') {
            $payload['integration_default_receive_statuses'] = $allowedStatuses ?: [IntegrationCatalogService::STATUS_INTER_RETURN];
        }

        if ($ruleKey === 'payment') {
            $payload['integration_default_payment_statuses'] = $allowedPaymentStatuses ?: [IntegrationCatalogService::PAYMENT_UNPAID];
        }

        $record->update($payload);
        $this->flushCache();
    }

    public function createRole(array $validated): string
    {
        if (!$this->tableExists()) {
            throw new RuntimeException('La table app_settings est indisponible.');
        }

        $roleKey = DB::transaction(function () use ($validated) {
            $record = AppSetting::query()->firstOrCreate([], $this->defaults());
            $catalog = $this->normalizeRoleCatalog($record->role_catalog ?? []);
            $roleKey = $this->makeRoleKey($validated['key'] ?? null, $validated['label'] ?? null);

            if (array_key_exists($roleKey, $catalog)) {
                throw new RuntimeException('Ce code role existe deja.');
            }

            $catalog[$roleKey] = $this->normalizeRoleMeta(array_merge($validated, [
                'key' => $roleKey,
                'is_system' => false,
            ]));

            $record->update([
                'role_catalog' => $catalog,
            ]);

            return $roleKey;
        });

        $this->flushCache();

        return $roleKey;
    }

    public function updateRole(string $roleKey, array $validated): string
    {
        if (!$this->tableExists()) {
            throw new RuntimeException('La table app_settings est indisponible.');
        }

        $newRoleKey = DB::transaction(function () use ($roleKey, $validated) {
            $record = AppSetting::query()->firstOrCreate([], $this->defaults());
            $catalog = $this->normalizeRoleCatalog($record->role_catalog ?? []);
            $role = $catalog[$roleKey] ?? null;

            if ($role === null) {
                throw new RuntimeException('Role introuvable.');
            }

            $isSystem = (bool) ($role['is_system'] ?? false);
            $newRoleKey = $isSystem
                ? $roleKey
                : $this->makeRoleKey($validated['key'] ?? $roleKey, $validated['label'] ?? ($role['label'] ?? $roleKey));

            if ($newRoleKey !== $roleKey && array_key_exists($newRoleKey, $catalog)) {
                throw new RuntimeException('Ce code role existe deja.');
            }

            $persistedPayload = array_merge($role, $validated, [
                'key' => $newRoleKey,
                'is_system' => $isSystem,
            ]);

            if ($isSystem) {
                $persistedPayload['portal'] = $role['portal'] ?? 'admin';
                $persistedPayload['manages_depots'] = (bool) ($role['manages_depots'] ?? false);
            }

            if ($newRoleKey !== $roleKey) {
                unset($catalog[$roleKey]);
            }

            $catalog[$newRoleKey] = $this->normalizeRoleMeta($persistedPayload);

            $record->update([
                'role_catalog' => $catalog,
                'integration_operation_rules' => $this->replaceRoleInIntegrationRules(
                    $record->integration_operation_rules ?? [],
                    $roleKey,
                    $newRoleKey
                ),
            ]);

            if ($newRoleKey !== $roleKey) {
                User::query()->where('role', $roleKey)->update(['role' => $newRoleKey]);
                AdminNotification::query()->where('audience_role', $roleKey)->update(['audience_role' => $newRoleKey]);

                IzoNetworkPost::query()
                    ->where('category', 'settings')
                    ->get()
                    ->each(function (IzoNetworkPost $post) use ($roleKey, $newRoleKey): void {
                        $post->target_roles = $this->replaceRoleInArray($post->target_roles ?? [], $roleKey, $newRoleKey);
                        $post->save();
                    });

                StockRule::query()->get()->each(function (StockRule $rule) use ($roleKey, $newRoleKey): void {
                    $rule->view_roles = $this->replaceRoleInArray($rule->view_roles ?? [], $roleKey, $newRoleKey);
                    $rule->execute_roles = $this->replaceRoleInArray($rule->execute_roles ?? [], $roleKey, $newRoleKey);
                    $rule->save();
                });
            }

            return $newRoleKey;
        });

        $this->flushCache();

        return $newRoleKey;
    }

    public function deleteRole(string $roleKey): void
    {
        if (!$this->tableExists()) {
            throw new RuntimeException('La table app_settings est indisponible.');
        }

        DB::transaction(function () use ($roleKey) {
            $record = AppSetting::query()->firstOrCreate([], $this->defaults());
            $catalog = $this->normalizeRoleCatalog($record->role_catalog ?? []);
            $role = $catalog[$roleKey] ?? null;

            if ($role === null) {
                throw new RuntimeException('Role introuvable.');
            }

            if ((bool) ($role['is_system'] ?? false)) {
                throw new RuntimeException('Les roles systeme ne peuvent pas etre supprimes.');
            }

            if (User::query()->where('role', $roleKey)->exists()) {
                throw new RuntimeException('Ce role est encore utilise par au moins un compte. Modifiez les comptes avant suppression.');
            }

            unset($catalog[$roleKey]);

            $record->update([
                'role_catalog' => $catalog,
                'integration_operation_rules' => $this->replaceRoleInIntegrationRules($record->integration_operation_rules ?? [], $roleKey),
            ]);

            IzoNetworkPost::query()
                ->where('category', 'settings')
                ->get()
                ->each(function (IzoNetworkPost $post) use ($roleKey): void {
                    $post->target_roles = $this->replaceRoleInArray($post->target_roles ?? [], $roleKey);
                    $post->save();
                });

            StockRule::query()->get()->each(function (StockRule $rule) use ($roleKey): void {
                $rule->view_roles = $this->replaceRoleInArray($rule->view_roles ?? [], $roleKey);
                $rule->execute_roles = $this->replaceRoleInArray($rule->execute_roles ?? [], $roleKey);
                $rule->save();
            });
        });

        $this->flushCache();
    }

    public function lines(string|array|null $value): array
    {
        $items = is_array($value)
            ? $value
            : preg_split('/\r\n|\r|\n|,/', (string) $value);

        return collect($items)
            ->map(fn ($item) => trim((string) $item))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function nullableString(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    private function defaultRoleCatalog(): array
    {
        return RoleCatalog::defaults();
    }

    private function defaultIntegrationOperationRules(): array
    {
        return [
            'send' => [
                'key' => 'send',
                'name' => 'Envoi',
                'icon' => 'arrow-up',
                'type' => 'send',
                'description' => 'Envoyer les commandes vers le partenaire externe pour le suivi et la livraison.',
                'is_active' => true,
                'view_roles' => ['admin', 'agent_stock', 'chef_stock', 'service_client'],
                'execute_roles' => ['admin', 'agent_stock', 'chef_stock'],
                'allowed_statuses' => [IntegrationCatalogService::STATUS_IN_DEPOT],
                'allowed_payment_statuses' => [IntegrationCatalogService::PAYMENT_UNPAID],
                'integration_tracking' => false,
                'requires_barcode' => true,
                'effect_order_status' => 'Inter-depot',
                'effect_payment_status' => 'En attente',
            ],
            'receive' => [
                'key' => 'receive',
                'name' => 'Reception',
                'icon' => 'inbox',
                'type' => 'receive',
                'description' => 'Receptionner les retours et confirmations en provenance du partenaire.',
                'is_active' => true,
                'view_roles' => ['admin', 'agent_stock', 'chef_stock', 'service_client'],
                'execute_roles' => ['admin', 'agent_stock', 'chef_stock'],
                'allowed_statuses' => [IntegrationCatalogService::STATUS_INTER_RETURN, IntegrationCatalogService::STATUS_RETURN],
                'allowed_payment_statuses' => [],
                'integration_tracking' => true,
                'requires_barcode' => true,
                'effect_order_status' => IntegrationCatalogService::STATUS_RETURN_RECEIVED,
                'effect_payment_status' => null,
            ],
            'payment' => [
                'key' => 'payment',
                'name' => 'Paiement',
                'icon' => 'credit-card-check',
                'type' => 'confirm-payment',
                'description' => 'Confirmer les paiements integres et rapprocher les commandes eligibles.',
                'is_active' => true,
                'view_roles' => ['admin', 'financier'],
                'execute_roles' => ['admin', 'financier'],
                'allowed_statuses' => [
                    IntegrationCatalogService::STATUS_DELIVERED,
                    IntegrationCatalogService::STATUS_RETURN_FINAL,
                    IntegrationCatalogService::STATUS_RETURN_RECEIVED,
                    IntegrationCatalogService::STATUS_INTER_RETURN,
                ],
                'allowed_payment_statuses' => ['En attente'],
                'integration_tracking' => false,
                'requires_barcode' => true,
                'effect_order_status' => null,
                'effect_payment_status' => IntegrationCatalogService::PAYMENT_PAID,
            ],
        ];
    }

    private function normalizeIntegrationOperationRules(array $rules): array
    {
        $defaults = $this->defaultIntegrationOperationRules();

        return collect($defaults)
            ->mapWithKeys(function (array $defaultRule, string $ruleKey) use ($rules) {
                $stored = is_array($rules[$ruleKey] ?? null) ? $rules[$ruleKey] : [];

                return [$ruleKey => array_merge($defaultRule, $stored, [
                    'view_roles' => array_values(array_unique($this->lines($stored['view_roles'] ?? $defaultRule['view_roles']))),
                    'execute_roles' => array_values(array_unique($this->lines($stored['execute_roles'] ?? $defaultRule['execute_roles']))),
                    'allowed_statuses' => $this->lines($stored['allowed_statuses'] ?? $defaultRule['allowed_statuses']),
                    'allowed_payment_statuses' => $this->lines($stored['allowed_payment_statuses'] ?? $defaultRule['allowed_payment_statuses']),
                    'is_active' => (bool) ($stored['is_active'] ?? $defaultRule['is_active']),
                    'integration_tracking' => (bool) ($stored['integration_tracking'] ?? $defaultRule['integration_tracking']),
                    'requires_barcode' => (bool) ($stored['requires_barcode'] ?? $defaultRule['requires_barcode']),
                ])];
            })
            ->all();
    }

    private function normalizeRoleCatalog(array $roles): array
    {
        $defaults = $this->defaultRoleCatalog();
        $customRoles = collect($roles)
            ->mapWithKeys(function ($meta, $key) {
                if (!is_array($meta) || !is_string($key)) {
                    return [];
                }

                return [$key => $meta];
            })
            ->reject(fn (array $meta, string $key) => array_key_exists($key, $defaults))
            ->map(fn (array $meta, string $key) => $this->normalizeRoleMeta(array_merge($meta, [
                'key' => $key,
                'is_system' => false,
            ])))
            ->all();

        $systemRoles = collect($defaults)
            ->mapWithKeys(function (array $defaultMeta, string $key) use ($roles) {
                $stored = is_array($roles[$key] ?? null) ? $roles[$key] : [];

                return [$key => $this->normalizeRoleMeta(array_merge($defaultMeta, $stored, [
                    'key'              => $key,
                    'is_system'        => true,
                    // Les définitions de scopes viennent TOUJOURS du code (RoleCatalog.php).
                    // Les valeurs stockées en DB ne doivent pas les écraser — elles contiennent
                    // souvent d'anciens noms ('caisse' au lieu de 'cash', scopes manquants…).
                    'default_scopes'   => $defaultMeta['default_scopes'],
                    'mandatory_scopes' => $defaultMeta['mandatory_scopes'],
                ]))];
            })
            ->all();

        return array_merge($systemRoles, $customRoles);
    }

    private function normalizeRoleMeta(array $meta): array
    {
        $portal = trim((string) ($meta['portal'] ?? 'admin'));
        if (!in_array($portal, ['admin', 'hr', 'driver', 'shipper', 'commercial'], true)) {
            $portal = 'admin';
        }

        $defaultScopes = $portal === 'admin'
            ? array_values(array_intersect($this->lines($meta['default_scopes'] ?? []), AdminAccessMatrix::allScopes()))
            : [];
        $mandatoryScopes = $portal === 'admin'
            ? array_values(array_intersect($this->lines($meta['mandatory_scopes'] ?? []), AdminAccessMatrix::allScopes()))
            : [];

        return [
            'key' => trim((string) ($meta['key'] ?? '')),
            'label' => trim((string) ($meta['label'] ?? '')),
            'portal' => $portal,
            'color' => trim((string) ($meta['color'] ?? '#4f46e5')) ?: '#4f46e5',
            'icon' => trim((string) ($meta['icon'] ?? 'ti ti-user')) ?: 'ti ti-user',
            'is_system' => (bool) ($meta['is_system'] ?? false),
            'manages_depots' => $portal === 'admin' && (bool) ($meta['manages_depots'] ?? false),
            'default_scopes' => $defaultScopes,
            'mandatory_scopes' => $mandatoryScopes,
            'available_for_registration' => (bool) ($meta['available_for_registration'] ?? true),
        ];
    }

    private function makeRoleKey(mixed $key, mixed $label): string
    {
        $candidate = trim((string) $key);

        if ($candidate === '') {
            $candidate = trim((string) $label);
        }

        $slug = (string) Str::of($candidate)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '_')
            ->trim('_');

        if ($slug === '') {
            throw new RuntimeException('Le code du role est invalide.');
        }

        return $slug;
    }

    private function replaceRoleInIntegrationRules(array $rules, string $roleKey, ?string $replacement = null): array
    {
        return collect($this->normalizeIntegrationOperationRules($rules))
            ->map(function (array $rule) use ($roleKey, $replacement) {
                $rule['view_roles'] = $this->replaceRoleInArray($rule['view_roles'] ?? [], $roleKey, $replacement);
                $rule['execute_roles'] = $this->replaceRoleInArray($rule['execute_roles'] ?? [], $roleKey, $replacement);

                return $rule;
            })
            ->all();
    }

    private function replaceRoleInArray(array $roles, string $roleKey, ?string $replacement = null): array
    {
        return collect($roles)
            ->map(fn ($role) => (string) $role === $roleKey ? $replacement : $role)
            ->filter(fn ($role) => $role !== null && trim((string) $role) !== '')
            ->map(fn ($role) => trim((string) $role))
            ->unique()
            ->values()
            ->all();
    }

    private function tableExists(): bool
    {
        if ($this->tableExists !== null) {
            return $this->tableExists;
        }

        try {
            return $this->tableExists = Schema::hasTable('app_settings');
        } catch (Throwable) {
            return $this->tableExists = false;
        }
    }

    /** Accessible publiquement pour les commandes artisan de diagnostic. */
    public function clearSettingsCache(): void
    {
        $this->flushCache();
    }

    private function flushCache(): void
    {
        $this->cache = null;

        $this->cacheStore()->forget(self::SETTINGS_CACHE_KEY);
    }

    private function cacheStore()
    {
        return Cache::store(app()->runningUnitTests() ? 'array' : config('cache.default'));
    }
}
