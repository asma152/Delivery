<?php

namespace Tests\Feature;

use App\Models\Depot;
use App\Models\Integration;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IntegrationPilotageDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_global_and_filtered_integration_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $axess = $this->createIntegration('Axess', 'axess-main');
        $ciblex = $this->createIntegration('Ciblex', 'ciblex-main');

        Order::factory()->create([
            'integration_id' => $axess->id,
            'integration_name' => $axess->name,
            'client_name' => 'Client Axess',
            'order_status' => 'LivrÃ©',
            'payment_status' => 'PayÃ©',
            'integration_status' => 'payment_confirmed',
            'integration_payment_confirmed_at' => now()->subHour(),
            'integration_sent_at' => now()->subDays(2),
            'city' => 'Casablanca',
        ]);

        Order::factory()->create([
            'integration_id' => $ciblex->id,
            'integration_name' => $ciblex->name,
            'client_name' => 'Client Ciblex',
            'order_status' => 'En livraison',
            'payment_status' => 'Non payÃ©',
            'integration_status' => 'sent',
            'integration_sent_at' => now()->subDays(1),
            'city' => 'Rabat',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.integrations.pilotage'))
            ->assertOk()
            ->assertSee('Performance par ville')
            ->assertSee('Alertes')
            ->assertSee('Nouvelle int');

        $this->actingAs($admin)
            ->get(route('admin.integrations.pilotage', ['integration_id' => $axess->id]))
            ->assertOk()
            ->assertSee('Axess')
            ->assertSee('Filtre actif')
            ->assertSee('Paiements collect');
    }

    public function test_admin_can_export_filtered_integration_orders(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $axess = $this->createIntegration('Axess', 'axess-export');

        Order::factory()->create([
            'integration_id' => $axess->id,
            'integration_name' => $axess->name,
            'client_name' => 'Commande Export',
            'phone' => '0600000000',
            'order_status' => 'LivrÃ©',
            'payment_status' => 'PayÃ©',
            'integration_status' => 'payment_confirmed',
            'integration_payment_confirmed_at' => now()->subMinutes(20),
            'city' => 'Fes',
            'total' => 120.5,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.integrations.pilotage', [
                'integration_id' => $axess->id,
                'action' => 'export',
            ]));

        $response
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->assertStringContainsString('Commande Export', $response->streamedContent());
    }

    public function test_admin_can_open_pilotage_when_api_alert_items_exist(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $inactive = $this->createIntegration('Ciblex Offline', 'ciblex-off', 'inactive');

        Order::factory()->create([
            'integration_id' => $inactive->id,
            'integration_name' => $inactive->name,
            'client_name' => 'Client Incident',
            'order_status' => 'En livraison',
            'payment_status' => 'Non payÃƒÂ©',
            'integration_status' => 'api_error',
            'updated_at' => now()->subDays(3),
            'integration_sent_at' => now()->subDays(4),
            'city' => 'Kenitra',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.integrations.pilotage'))
            ->assertOk()
            ->assertSee('API inactive')
            ->assertSee('Ciblex Offline');
    }

    public function test_admin_can_open_integration_pages_with_legacy_password_values(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $integrationId = DB::table('integrations')->insertGetId([
            'name' => 'Legacy Axess',
            'short_name' => 'legacy-ax',
            'type' => 'AXESS',
            'status' => 'active',
            'auth_username' => 'legacy_user',
            'auth_password' => 'legacy-clear-secret',
            'requires_barcode' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $integration = Integration::query()->findOrFail($integrationId);

        $this->actingAs($admin)
            ->get(route('admin.integrations.index'))
            ->assertOk()
            ->assertSee('Legacy Axess');

        $this->actingAs($admin)
            ->get(route('admin.integrations.edit', $integration))
            ->assertOk()
            ->assertSee('Avant de publier');

        $this->actingAs($admin)
            ->get(route('admin.integrations.pilotage', ['integration_id' => $integration->id]))
            ->assertOk()
            ->assertSee('Legacy Axess')
            ->assertSee('Filtre actif');
    }

    public function test_admin_can_update_integration_configuration_and_sync_real_values_to_database(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $integration = $this->createIntegration('Axess Config', 'ax-config');
        $depot = Depot::query()->create([
            'name' => 'Depot Test',
            'code' => 'DPT-TEST',
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.integrations.update', $integration), [
                'name' => 'Axess Config Mise a jour',
                'short_name' => 'ax-config',
                'type' => 'AXESS',
                'is_active' => '1',
                'auth_username' => 'api_user_axess',
                'auth_password' => 'super-secret-api',
                'delivery_rate' => 18.75,
                'return_rate' => 6.50,
                'depot_ids' => [$depot->id],
                'trigger_cities' => ['Casablanca', 'Rabat'],
                'send_allowed_statuses' => "Au dÃƒÂ©pÃƒÂ´t\nEn attente",
                'send_allowed_payment_statuses' => "Non payÃƒÂ©\nEn attente",
                'receive_allowed_statuses' => "Inter-retour\nRetour",
                'payment_allowed_statuses' => "Non payÃƒÂ©\nEn attente",
                'requires_barcode' => '1',
                'notes' => 'Configuration mise a jour',
            ])
            ->assertRedirect(route('admin.integrations.index'))
            ->assertSessionHas('success');

        $integration->refresh();

        $this->assertSame('Axess Config Mise a jour', $integration->name);
        $this->assertSame('api_user_axess', $integration->auth_username);
        $this->assertSame('super-secret-api', $integration->auth_password);
        $this->assertSame('active', $integration->status);
        $this->assertSame(['Casablanca', 'Rabat'], $integration->trigger_cities);
        $this->assertSame(['Au dÃƒÂ©pÃƒÂ´t', 'En attente'], $integration->send_allowed_statuses);
        $this->assertSame(['Non payÃƒÂ©', 'En attente'], $integration->send_allowed_payment_statuses);
        $this->assertSame(['Inter-retour', 'Retour'], $integration->receive_allowed_statuses);
        $this->assertSame(['Non payÃƒÂ©', 'En attente'], $integration->payment_allowed_statuses);
        $this->assertTrue($integration->requires_barcode);
        $this->assertSame([$depot->id], $integration->depots()->pluck('depots.id')->all());
    }

    private function createIntegration(string $name, string $shortName, string $status = 'active'): Integration
    {
        return Integration::query()->create([
            'name' => $name,
            'short_name' => $shortName,
            'type' => 'AXESS',
            'status' => $status,
            'requires_barcode' => true,
        ]);
    }
}
