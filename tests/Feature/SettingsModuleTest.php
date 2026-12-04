<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\IzoNetworkPost;
use App\Models\Order;
use App\Models\StockRule;
use App\Models\User;
use App\Services\Settings\AppSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_settings_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Module configuration')
            ->assertSee('Workflow integrations');
    }

    public function test_admin_can_update_branding_and_workflow_settings(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->put(route('admin.settings.branding.update'), [
            'company_name' => 'Wassili Route Pro',
            'support_phone' => '21650001122',
            'support_email' => 'support@izo.test',
            'label_title' => 'BL Wassili PRO',
            'label_footer' => 'Footer logistique personnalise',
        ])->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success', 'Configuration branding mise a jour.');

        $this->actingAs($admin)->put(route('admin.settings.workflow.update'), [
            'integration_trigger_cities' => "Tunis\nSfax\nSousse",
            'integration_default_send_statuses' => "Au dépôt\nEn livraison",
            'integration_default_send_payment_statuses' => "Non payé",
            'integration_default_receive_statuses' => "Inter-retour\nRetour reçu",
            'integration_default_payment_statuses' => "Non payé\nEn attente",
            'integration_requires_barcode' => '0',
        ])->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success', 'Configuration workflow mise a jour.');

        $settings = AppSetting::query()->firstOrFail();

        $this->assertSame('Wassili Route Pro', $settings->company_name);
        $this->assertSame('21650001122', $settings->support_phone);
        $this->assertSame('support@izo.test', $settings->support_email);
        $this->assertSame('BL Wassili PRO', $settings->label_title);
        $this->assertSame('Footer logistique personnalise', $settings->label_footer);
        $this->assertSame(['Tunis', 'Sfax', 'Sousse'], $settings->integration_trigger_cities);
        $this->assertSame(['Au dépôt', 'En livraison'], $settings->integration_default_send_statuses);
        $this->assertSame(['Inter-retour', 'Retour reçu'], $settings->integration_default_receive_statuses);
        $this->assertFalse($settings->integration_requires_barcode);
    }

    public function test_settings_cache_is_refreshed_after_branding_update(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $service = app(AppSettingsService::class);

        $this->assertSame('Wassili Route', $service->all()['company_name']);

        $this->actingAs($admin)->put(route('admin.settings.branding.update'), [
            'company_name' => 'Wassili Route Secure',
            'support_phone' => '21611112222',
            'support_email' => 'ops@izo.test',
            'label_title' => 'BL Wassili Route',
            'label_footer' => 'Footer stable',
        ])->assertRedirect(route('admin.settings.index'));

        $this->assertSame('Wassili Route Secure', $service->all()['company_name']);
        $this->assertSame('ops@izo.test', $service->all()['support_email']);
    }

    public function test_admin_can_update_stock_rule_from_settings_module(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->put(route('admin.settings.stock-rule.update'), [
            'name' => 'Stock central Izo',
            'icon' => 'Scan',
            'is_active' => '1',
            'view_roles' => ['admin', 'agent_stock', 'chef_stock'],
            'execute_roles' => ['admin', 'chef_stock'],
        ])->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success', 'Configuration stock centralisee mise a jour.');

        $rule = StockRule::query()->firstOrFail();

        $this->assertSame('Stock central Izo', $rule->name);
        $this->assertSame('Scan', $rule->icon);
        $this->assertTrue($rule->is_active);
        $this->assertSame(['admin', 'agent_stock', 'chef_stock'], $rule->view_roles);
        $this->assertSame(['admin', 'chef_stock'], $rule->execute_roles);
        $this->assertSame(['En attente'], $rule->allowed_statuses);
        $this->assertTrue($rule->requires_depot);
        $this->assertSame('Au dépôt', $rule->target_status);
    }

    public function test_admin_can_update_configuration_announcement(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->put(route('admin.settings.announcements.update'), [
            'title' => 'Process integrations',
            'message' => 'Merci de verifier les lots integration avant 18h.',
            'color' => 'amber',
            'direction' => 'rtl',
            'target_roles' => ['admin', 'agent_stock', 'chef_stock'],
            'is_published' => '1',
        ])->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success', 'Annonce configuration mise a jour.');

        $post = IzoNetworkPost::query()->firstOrFail();

        $this->assertSame('settings', $post->category);
        $this->assertSame('Process integrations', $post->title);
        $this->assertSame('Merci de verifier les lots integration avant 18h.', $post->message);
        $this->assertSame('amber', $post->color);
        $this->assertSame('rtl', $post->direction);
        $this->assertSame(['admin', 'agent_stock', 'chef_stock'], $post->target_roles);
        $this->assertTrue($post->is_published);
        $this->assertNotNull($post->published_at);
    }

    public function test_admin_can_update_integration_operation_rule_from_settings(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->put(route('admin.settings.integration-rule.update', 'payment'), [
            'name' => 'Paiement',
            'icon' => 'credit-card-check',
            'type' => 'confirm-payment',
            'description' => 'Valider les paiements partenaires confirmes.',
            'is_active' => '1',
            'view_roles' => ['admin', 'financier'],
            'execute_roles' => ['admin', 'financier'],
            'allowed_statuses' => ['Livre', 'Retour final', 'Retour recu', 'Inter-retour'],
            'allowed_payment_statuses' => ['En attente'],
            'requires_barcode' => '1',
            'effect_order_status' => '',
            'effect_payment_status' => 'Paye',
        ])->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success', 'Regle integration mise a jour.');

        $settings = AppSetting::query()->firstOrFail();
        $rule = $settings->integration_operation_rules['payment'];

        $this->assertSame('Paiement', $rule['name']);
        $this->assertSame('credit-card-check', $rule['icon']);
        $this->assertSame('confirm-payment', $rule['type']);
        $this->assertSame('Valider les paiements partenaires confirmes.', $rule['description']);
        $this->assertTrue($rule['is_active']);
        $this->assertSame(['admin', 'financier'], $rule['view_roles']);
        $this->assertSame(['admin', 'financier'], $rule['execute_roles']);
        $this->assertSame(['Livre', 'Retour final', 'Retour recu', 'Inter-retour'], $rule['allowed_statuses']);
        $this->assertSame(['En attente'], $rule['allowed_payment_statuses']);
        $this->assertTrue($rule['requires_barcode']);
        $this->assertSame('Paye', $rule['effect_payment_status']);
        $this->assertNull($rule['effect_order_status']);
    }

    public function test_admin_can_create_rename_and_delete_custom_role(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->post(route('admin.settings.roles.store'), [
            'label' => 'Superviseur qualite',
            'key' => 'superviseur_qualite',
            'portal' => 'admin',
            'color' => '#2563eb',
            'icon' => 'ti ti-shield-check',
            'available_for_registration' => '1',
            'default_scopes' => ['dashboard', 'orders'],
            'mandatory_scopes' => ['orders'],
        ])->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success', 'Role ajoute avec succes.');

        $settings = AppSetting::query()->firstOrFail();
        $this->assertArrayHasKey('superviseur_qualite', $settings->role_catalog);
        $this->assertSame('Superviseur qualite', $settings->role_catalog['superviseur_qualite']['label']);

        $customUser = User::factory()->create([
            'role' => 'superviseur_qualite',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->put(route('admin.settings.roles.update', 'superviseur_qualite'), [
            'label' => 'Controle qualite',
            'key' => 'controle_qualite',
            'portal' => 'admin',
            'color' => '#1d4ed8',
            'icon' => 'ti ti-shield-star',
            'available_for_registration' => '1',
            'default_scopes' => ['dashboard', 'orders', 'notifications'],
            'mandatory_scopes' => ['orders'],
        ])->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success', 'Role mis a jour avec succes.');

        $settings->refresh();
        $this->assertArrayNotHasKey('superviseur_qualite', $settings->role_catalog);
        $this->assertArrayHasKey('controle_qualite', $settings->role_catalog);
        $this->assertSame('Controle qualite', $settings->role_catalog['controle_qualite']['label']);

        $customUser->refresh();
        $this->assertSame('controle_qualite', $customUser->role);

        $customUser->update(['role' => 'admin']);

        $this->actingAs($admin)->delete(route('admin.settings.roles.destroy', 'controle_qualite'))
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success', 'Role supprime avec succes.');

        $settings->refresh();
        $this->assertArrayNotHasKey('controle_qualite', $settings->role_catalog);
    }

    public function test_delivery_notes_use_configured_document_labels(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'phone' => '58119368',
            'address' => 'Kairouan',
        ]);

        AppSetting::query()->create([
            'company_name' => 'Wassili Route Pro',
            'label_title' => 'BL Wassili PRO',
            'label_footer' => 'Footer logistique personnalise',
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'client_name' => 'Hanen',
            'phone' => '23090714',
            'city' => 'Ariana',
            'address' => 'Manzah 6 Ariana',
            'content' => '1',
            'notes' => 'Permettre d ouvrir',
            'payment_status' => 'Non payé',
            'total' => 123,
            'external_barcode' => '000010069477',
        ]);

        $this->actingAs($admin)->post(route('admin.orders.documents.delivery-notes'), [
            'order_ids' => [$order->id],
        ])->assertOk()
            ->assertSee('BL Wassili PRO', false)
            ->assertSee('Footer logistique personnalise', false);
    }
}
