<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\Depot;
use App\Models\Integration;
use App\Models\IzoNetworkPost;
use App\Services\Integrations\IntegrationCatalogService;
use App\Services\Settings\AppSettingsService;
use App\Services\Stock\StockWorkflowService;
use App\Support\Admin\AdminAccessMatrix;
use App\Support\Roles\RoleCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        private readonly AppSettingsService $settings,
        private readonly IntegrationCatalogService $catalog,
        private readonly StockWorkflowService $stockWorkflow
    ) {
    }

    public function index(): View
    {
        $defaults = $this->settings->all();
        $stockRule = $this->stockWorkflow->stockRule();
        $roleCatalog = $this->roleCatalog();
        $integrationRules = $this->settings->integrationOperationRules();
        $orderStatusCatalog = $this->orderStatusCatalog();
        $paymentStatusCatalog = $this->paymentStatusCatalog();
        $announcement = IzoNetworkPost::query()
            ->where('category', 'settings')
            ->latest('id')
            ->first();
        $depots = Depot::query()
            ->with('responsible:id,name')
            ->orderByDesc('is_default')
            ->orderByDesc('status')
            ->orderBy('name')
            ->get();
        $integrations = Integration::query()
            ->withCount(['orders', 'operations', 'depots'])
            ->orderBy('name')
            ->get();

        return view('admin.settings.index', [
            'settings' => $defaults,
            'cityOptions' => $this->catalog->cityOptions(),
            'stockRule' => $stockRule,
            'stockRoleOptions' => $this->stockWorkflow->roleOptions(),
            'stockIconOptions' => $this->stockWorkflow->iconOptions(),
            'roleCatalog' => $roleCatalog,
            'roleMatrixRows' => $this->roleMatrixRows($roleCatalog, $integrationRules),
            'statusCatalog' => $orderStatusCatalog,
            'paymentStatusCatalog' => $paymentStatusCatalog,
            'integrationRules' => $integrationRules,
            'operationRuleCards' => $this->operationRuleCards($stockRule),
            'announcement' => $announcement,
            'announcementColorOptions' => $this->announcementColorOptions(),
            'announcementDirectionOptions' => $this->announcementDirectionOptions(),
            'accessDefinitions' => AdminAccessMatrix::definitions(),
            'depots' => $depots,
            'integrations' => $integrations,
            'metrics' => [
                'roles' => count($roleCatalog),
                'statuses' => count($orderStatusCatalog) + count($paymentStatusCatalog),
                'active_depots' => $depots->where('status', 'active')->count(),
                'active_integrations' => $integrations->where('status', 'active')->count(),
            ],
        ]);
    }

    public function updateBranding(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:120'],
            'support_phone' => ['nullable', 'string', 'max:60'],
            'support_email' => ['nullable', 'email', 'max:120'],
            'label_title' => ['nullable', 'string', 'max:120'],
            'label_footer' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $this->settings->updateBranding($validated, $request->file('logo'));

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Configuration branding mise a jour.');
    }

    public function updateWorkflow(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'integration_trigger_cities' => ['nullable'],
            'integration_default_send_statuses' => ['nullable'],
            'integration_default_send_payment_statuses' => ['nullable'],
            'integration_default_receive_statuses' => ['nullable'],
            'integration_default_payment_statuses' => ['nullable'],
            'integration_requires_barcode' => ['nullable', 'boolean'],
        ]);

        $this->settings->updateWorkflow($validated);

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Configuration workflow mise a jour.');
    }

    public function updateStockRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'icon' => ['required', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'view_roles' => ['required', 'array', 'min:1'],
            'view_roles.*' => ['string', 'max:100'],
            'execute_roles' => ['required', 'array', 'min:1'],
            'execute_roles.*' => ['string', 'max:100'],
        ]);

        $this->stockWorkflow->updateRule(
            $this->stockWorkflow->stockRule(),
            $validated
        );

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Configuration stock centralisee mise a jour.');
    }

    public function updateAnnouncement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'post_id' => ['nullable', 'integer', 'exists:izo_network_posts,id'],
            'title' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:1500'],
            'color' => ['required', Rule::in(array_column($this->announcementColorOptions(), 'value'))],
            'direction' => ['required', Rule::in(array_column($this->announcementDirectionOptions(), 'value'))],
            'target_roles' => ['nullable', 'array'],
            'target_roles.*' => ['string', 'max:60'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $post = isset($validated['post_id'])
            ? IzoNetworkPost::query()->where('category', 'settings')->find($validated['post_id'])
            : null;

        $published = $request->boolean('is_published');
        $payload = [
            'created_by' => $post?->created_by ?: auth()->id(),
            'title' => trim((string) $validated['title']),
            'message' => trim((string) $validated['message']),
            'category' => 'settings',
            'color' => $validated['color'],
            'direction' => $validated['direction'],
            'target_roles' => array_values(array_unique($validated['target_roles'] ?? [])),
            'is_published' => $published,
            'published_at' => $published
                ? (($post?->is_published && $post?->is_active) ? $post->published_at : now())
                : null,
        ];

        if ($post) {
            $post->update($payload);
        } else {
            IzoNetworkPost::query()->create($payload);
        }

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Annonce configuration mise a jour.');
    }

    public function updateIntegrationRule(Request $request, string $ruleKey): RedirectResponse
    {
        abort_unless(in_array($ruleKey, ['send', 'receive', 'payment'], true), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'icon' => ['required', 'string', 'max:80'],
            'type' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'view_roles' => ['required', 'array', 'min:1'],
            'view_roles.*' => ['string', 'max:60'],
            'execute_roles' => ['required', 'array', 'min:1'],
            'execute_roles.*' => ['string', 'max:60'],
            'allowed_statuses' => ['nullable', 'array'],
            'allowed_statuses.*' => ['string', 'max:120'],
            'allowed_payment_statuses' => ['nullable', 'array'],
            'allowed_payment_statuses.*' => ['string', 'max:120'],
            'integration_tracking' => ['nullable', 'boolean'],
            'requires_barcode' => ['nullable', 'boolean'],
            'effect_order_status' => ['nullable', 'string', 'max:120'],
            'effect_payment_status' => ['nullable', 'string', 'max:120'],
        ]);

        $this->settings->updateIntegrationOperationRule($ruleKey, $validated);

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Regle integration mise a jour.');
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $validated = $this->validateRolePayload($request, true);
        $this->settings->createRole($validated);

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Role ajoute avec succes.');
    }

    public function updateRole(Request $request, string $roleKey): RedirectResponse
    {
        $validated = $this->validateRolePayload($request, false);
        $this->settings->updateRole($roleKey, $validated);

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Role mis a jour avec succes.');
    }

    public function destroyRole(string $roleKey): RedirectResponse
    {
        try {
            $this->settings->deleteRole($roleKey);
        } catch (\RuntimeException $exception) {
            return redirect()
                ->route('admin.settings.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Role supprime avec succes.');
    }

    private function roleCatalog(): array
    {
        return $this->settings->roleCatalog();
    }

    private function roleMatrixRows(array $roleCatalog, array $integrationRules): array
    {
        $commandPresets = [
            'admin' => ['view:all', 'create:all', 'edit:all', 'delete:all', 'change_status:all', 'sensitive_data:all'],
            'agent_stock' => ['view:depot', 'create:depot', 'edit:depot', 'change_status:depot'],
            'chef_stock' => ['view:depot', 'create:depot', 'edit:depot', 'change_status:depot'],
            'livreur' => ['view:assigned', 'change_status:assigned'],
            'livreur_prive' => ['view:assigned', 'change_status:assigned'],
            'driver' => ['view:assigned', 'change_status:assigned'],
            'financier' => ['view:payments', 'confirm:payments', 'export:payments'],
            'rh' => ['view:attendance', 'validate:attendance', 'view:payroll'],
            'service_client' => ['view:orders', 'change_status:orders', 'view:returns'],
            'expediteur' => ['view:owned', 'create:owned', 'edit:owned', 'price:update'],
            'shipper' => ['view:owned', 'create:owned', 'edit:owned', 'price:update'],
        ];

        $operationPresets = [
            'admin' => ['pickup:view|open|close', 'runsheet:view|open|close', 'payment:view|open|close', 'return:view|open|close'],
            'agent_stock' => ['pickup:view|open|close', 'runsheet:view|open|close', 'return:view|open|close'],
            'chef_stock' => ['pickup:view|open|close', 'runsheet:view|open|close', 'return:view|open|close', 'presence:view|submit'],
            'livreur' => ['pickup:view|close', 'runsheet:view|close'],
            'livreur_prive' => ['pickup:view|close', 'runsheet:view|close|receive'],
            'driver' => ['pickup:view|close', 'runsheet:view|close'],
            'financier' => ['runsheet:view', 'payment:view|open|close'],
            'rh' => ['attendance:view|validate', 'payroll:view|close'],
            'service_client' => ['pickup:view', 'runsheet:view', 'return:view'],
            'expediteur' => ['pickup:view|open', 'payment:view|receive', 'return:view|receive'],
            'shipper' => ['pickup:view|open', 'payment:view|receive', 'return:view|receive'],
        ];

        $integrationPermissionRows = [];

        foreach ($roleCatalog as $roleKey => $roleMeta) {
            $integrationPermissions = [];

            foreach ($integrationRules as $rule) {
                $label = mb_strtolower((string) ($rule['name'] ?? $rule['key']));

                if (in_array($roleKey, $rule['view_roles'] ?? [], true)) {
                    $integrationPermissions[] = $label . ':view';
                }

                if (in_array($roleKey, $rule['execute_roles'] ?? [], true)) {
                    $integrationPermissions[] = $label . ':execute';
                }
            }

            $integrationPermissionRows[] = [
                'key' => $roleKey,
                'label' => $roleMeta['label'],
                'color' => $roleMeta['color'],
                'icon' => $roleMeta['icon'],
                'command_permissions' => $commandPresets[$roleKey] ?? [],
                'operation_permissions' => $operationPresets[$roleKey] ?? [],
                'integration_permissions' => $integrationPermissions,
            ];
        }

        return $integrationPermissionRows;
    }

    private function orderStatusCatalog(): array
    {
        $activeStatuses = [
            'En attente',
            'Au dépôt',
            'En livraison',
            'À vérifier',
            'Retour dépôt',
            'Livré',
            'Retour',
            'Retour final',
            'Retour reçu',
            'Inter-retour',
        ];

        return [
            ['label' => 'En attente',   'kind' => 'order', 'active' => true,  'color' => '#f59e0b', 'source' => 'systeme'],
            ['label' => 'À ramasser',   'kind' => 'order', 'active' => false, 'color' => '#a78bfa', 'source' => 'catalogue'],
            ['label' => 'Ramassé',      'kind' => 'order', 'active' => false, 'color' => '#14b8a6', 'source' => 'catalogue'],
            ['label' => 'Au dépôt',     'kind' => 'order', 'active' => true,  'color' => '#4f46e5', 'source' => 'systeme'],
            ['label' => 'En livraison', 'kind' => 'order', 'active' => true,  'color' => '#8b5cf6', 'source' => 'systeme'],
            ['label' => 'À vérifier',   'kind' => 'order', 'active' => true,  'color' => '#fb923c', 'source' => 'systeme'],
            ['label' => 'Retour dépôt', 'kind' => 'order', 'active' => true,  'color' => '#ef4444', 'source' => 'systeme'],
            ['label' => 'Livré',        'kind' => 'order', 'active' => true,  'color' => '#22c55e', 'source' => 'systeme'],
            ['label' => 'Retour final', 'kind' => 'order', 'active' => true,  'color' => '#b45309', 'source' => 'systeme'],
            ['label' => 'Retour reçu',  'kind' => 'order', 'active' => true,  'color' => '#c084fc', 'source' => 'systeme'],
            ['label' => 'Inter-dépôt',  'kind' => 'order', 'active' => false, 'color' => '#f59e0b', 'source' => 'catalogue'],
            ['label' => 'Inter-retour', 'kind' => 'order', 'active' => true,  'color' => '#ef4444', 'source' => 'systeme'],
        ];
    }

    private function paymentStatusCatalog(): array
    {
        return [
            ['label' => 'Non payé',   'kind' => 'payment', 'active' => true, 'color' => '#ef4444'],
            ['label' => 'En attente', 'kind' => 'payment', 'active' => true, 'color' => '#f59e0b'],
            ['label' => 'Payé',       'kind' => 'payment', 'active' => true, 'color' => '#22c55e'],
        ];
    }

    private function operationRuleCards($stockRule): array
    {
        return [
            [
                'title' => 'Pickup',
                'description' => 'Ouverture et cloture des lots de prise en charge commandes.',
                'view_roles' => ['admin', 'agent_stock', 'chef_stock', 'service_client', 'expediteur'],
                'execute_roles' => ['admin', 'agent_stock', 'chef_stock', 'expediteur'],
                'allowed_statuses' => ['En attente'],
                'target_status' => 'Au dépôt',
                'route' => route('admin.orders.index'),
            ],
            [
                'title' => 'Runsheet',
                'description' => 'Generation, ouverture et fermeture des feuille de route.',
                'view_roles' => ['admin', 'agent_stock', 'chef_stock', 'livreur', 'livreur_prive'],
                'execute_roles' => ['admin', 'agent_stock', 'chef_stock', 'livreur', 'livreur_prive'],
                'allowed_statuses' => ['Au dépôt', 'En livraison'],
                'target_status' => 'En livraison',
                'route' => route('admin.runsheets.index'),
            ],
            [
                'title' => 'Paiement',
                'description' => 'Ouverture, confirmation et cloture des lots de paiement.',
                'view_roles' => ['admin', 'financier'],
                'execute_roles' => ['admin', 'financier'],
                'allowed_statuses' => ['Livré'],
                'target_status' => 'Payé',
                'route' => route('admin.payments.index'),
            ],
            [
                'title' => 'Retour',
                'description' => 'Traitement des lots retour, reception et remise finale.',
                'view_roles' => ['admin', 'service_client', 'chef_stock'],
                'execute_roles' => ['admin', 'service_client', 'chef_stock'],
                'allowed_statuses' => ['Retour dépôt', 'Retour final', 'Retour reçu'],
                'target_status' => 'Retour final',
                'route' => route('admin.returns.index'),
            ],
            [
                'title' => 'Ajouter au stock',
                'description' => 'Regle centrale branchee sur la table stock_rules.',
                'view_roles' => $stockRule->view_roles ?? [],
                'execute_roles' => $stockRule->execute_roles ?? [],
                'allowed_statuses' => $stockRule->allowed_statuses ?? [],
                'target_status' => $stockRule->target_status,
                'route' => route('admin.stock.index'),
            ],
        ];
    }

    private function validateRolePayload(Request $request, bool $creating): array
    {
        $validated = $request->validate([
            'key' => [$creating ? 'nullable' : 'sometimes', 'string', 'max:60'],
            'label' => ['required', 'string', 'max:120'],
            'portal' => ['required', Rule::in(['admin', 'hr', 'driver', 'shipper'])],
            'color' => ['required', 'string', 'max:20'],
            'icon' => ['required', 'string', 'max:80'],
            'manages_depots' => ['nullable', 'boolean'],
            'available_for_registration' => ['nullable', 'boolean'],
            'default_scopes' => ['nullable', 'array'],
            'default_scopes.*' => ['string', Rule::in(AdminAccessMatrix::allScopes())],
            'mandatory_scopes' => ['nullable', 'array'],
            'mandatory_scopes.*' => ['string', Rule::in(AdminAccessMatrix::allScopes())],
        ]);

        if (($validated['portal'] ?? 'admin') !== 'admin') {
            $validated['default_scopes'] = [];
            $validated['mandatory_scopes'] = [];
            $validated['manages_depots'] = false;
        }

        return $validated;
    }

    private function announcementColorOptions(): array
    {
        return [
            ['value' => 'indigo', 'label' => 'Indigo'],
            ['value' => 'amber', 'label' => 'Jaune'],
            ['value' => 'emerald', 'label' => 'Vert'],
            ['value' => 'rose', 'label' => 'Rouge'],
            ['value' => 'sky', 'label' => 'Bleu'],
        ];
    }

    private function announcementDirectionOptions(): array
    {
        return [
            ['value' => 'ltr', 'label' => 'Left to Right'],
            ['value' => 'rtl', 'label' => 'Right to Left'],
        ];
    }
}
