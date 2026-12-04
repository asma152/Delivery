<?php

namespace Tests\Feature;

use App\Models\AdminNotification;
use App\Models\Order;
use App\Models\Runsheet;
use App\Models\User;
use App\Services\Drivers\DriverPortalService;
use App\Services\Integrations\IntegrationCatalogService;
use App\Services\Runsheets\RunsheetWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_dashboard_redirects_from_generic_dashboard(): void
    {
        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $this->actingAs($driver)->get(route('dashboard'))
            ->assertRedirect(route('driver.dashboard'));
    }

    public function test_driver_cannot_open_admin_dashboard_anymore(): void
    {
        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $this->actingAs($driver)->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_driver_cannot_open_hr_dashboard(): void
    {
        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $this->actingAs($driver)->get(route('hr.dashboard'))
            ->assertForbidden();
    }

    public function test_driver_dashboard_shows_assigned_runsheet_overview(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
            'name' => 'Livreur Atlas',
        ]);

        $order = Order::factory()->create([
            'order_status' => IntegrationCatalogService::STATUS_IN_DEPOT,
            'client_name' => 'Client Runsheet',
            'external_barcode' => 'DRV-PORTAL-001',
        ]);

        $this->actingAs($admin)->post(route('admin.runsheets.store'), [
            'driver_id' => $driver->id,
            'order_ids' => [$order->id],
            'notes' => 'Tournee zone nord',
        ])->assertSessionHas('success', 'Runsheet ouverte avec succes.');

        $runsheet = Runsheet::query()->latest('id')->firstOrFail();

        $this->actingAs($driver)->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Livreur Atlas')
            ->assertSee('Runsheet #' . $runsheet->id)
            ->assertSee('Tableau de bord')
            ->assertSee('Voir la runsheet');
    }

    public function test_driver_can_update_outcome_on_assigned_runsheet(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $order = Order::factory()->create([
            'order_status' => IntegrationCatalogService::STATUS_IN_DEPOT,
            'external_barcode' => 'DRV-PORTAL-002',
        ]);

        $this->actingAs($admin)->post(route('admin.runsheets.store'), [
            'driver_id' => $driver->id,
            'order_ids' => [$order->id],
        ])->assertSessionHas('success', 'Runsheet ouverte avec succes.');

        $runsheet = Runsheet::query()->latest('id')->firstOrFail();

        $this->actingAs($driver)
            ->from(route('driver.dashboard'))
            ->post(route('driver.runsheets.orders.status.update', [$runsheet, $order]), [
                'driver_outcome' => 'delivered',
            ])->assertRedirect(route('driver.dashboard'))
            ->assertSessionHas('success', 'Resultat terrain enregistre avec succes.');

        $order->refresh();

        $this->assertSame(IntegrationCatalogService::STATUS_DELIVERED, $order->order_status);
        $this->assertStringContainsString('Livraison', (string) $order->sub_status);
        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'action' => 'runsheet_outcome_updated',
            'actor_id' => $driver->id,
        ]);
    }

    public function test_driver_contact_actions_are_logged_in_order_history(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
            'name' => 'Livreur Contact',
        ]);

        $order = Order::factory()->create([
            'order_status' => IntegrationCatalogService::STATUS_IN_DEPOT,
            'external_barcode' => 'DRV-CONTACT-001',
            'phone' => '20111222',
            'current_depot' => 'IZO-1 - Dépôt Wassili Route',
        ]);

        $this->actingAs($admin)->post(route('admin.runsheets.store'), [
            'driver_id' => $driver->id,
            'order_ids' => [$order->id],
        ])->assertSessionHas('success', 'Runsheet ouverte avec succes.');

        $runsheet = Runsheet::query()->latest('id')->firstOrFail();

        $this->actingAs($driver)
            ->postJson(route('driver.runsheets.orders.contact.store', [$runsheet, $order]), [
                'channel' => 'phone',
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'action' => 'driver_client_call',
            'actor_id' => $driver->id,
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.transfers.traceability.index', [
                'q' => $order->id,
                'json' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonFragment([
                'action' => 'driver_client_call',
                'title' => 'Client appele par le livreur',
            ]);
    }

    public function test_driver_non_delivered_note_is_mapped_automatically(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $order = Order::factory()->create([
            'order_status' => IntegrationCatalogService::STATUS_IN_DEPOT,
            'external_barcode' => 'DRV-PORTAL-002B',
        ]);

        $this->actingAs($admin)->post(route('admin.runsheets.store'), [
            'driver_id' => $driver->id,
            'order_ids' => [$order->id],
        ])->assertSessionHas('success', 'Runsheet ouverte avec succes.');

        $runsheet = Runsheet::query()->latest('id')->firstOrFail();

        $this->actingAs($driver)
            ->from(route('driver.dashboard'))
            ->post(route('driver.runsheets.orders.status.update', [$runsheet, $order]), [
                'driver_outcome' => 'no_answer',
            ])->assertRedirect(route('driver.dashboard'))
            ->assertSessionHas('success', 'Resultat terrain enregistre avec succes.');

        $order->refresh();

        $this->assertSame(IntegrationCatalogService::STATUS_RETURN_DEPOT, $order->order_status);
        $this->assertSame('Tentative n°1 - pas de reponse', $order->sub_status);
        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'action' => 'runsheet_outcome_updated',
            'actor_id' => $driver->id,
        ]);
    }

    public function test_driver_outcome_options_match_latest_runsheet_reasons(): void
    {
        $options = collect(RunsheetWorkflowService::driverOutcomeOptions());
        $values = $options->pluck('value');
        $labels = $options->pluck('label');

        $this->assertFalse($values->contains('to_verify'));
        $this->assertFalse($values->contains('other_location'));
        $this->assertTrue($values->contains('inaccessible_access'));
        $this->assertTrue($values->contains('force_majeure'));
        $this->assertTrue($values->contains('postponed_dated'));
        $this->assertTrue($labels->contains('Accès inaccessible'));
        $this->assertTrue($labels->contains('Force majeure'));
        $this->assertTrue($labels->contains('Reporté daté'));
    }

    public function test_driver_can_open_current_runsheet_history_and_detail_pages(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $order = Order::factory()->create([
            'order_status' => IntegrationCatalogService::STATUS_IN_DEPOT,
            'client_name' => 'History Client',
            'external_barcode' => 'DRV-PORTAL-004',
        ]);

        $this->actingAs($admin)->post(route('admin.runsheets.store'), [
            'driver_id' => $driver->id,
            'order_ids' => [$order->id],
        ])->assertSessionHas('success', 'Runsheet ouverte avec succes.');

        $runsheet = Runsheet::query()->latest('id')->firstOrFail();

        $this->actingAs($driver)->get(route('driver.runsheets.current'))
            ->assertOk()
            ->assertSee('Ma runsheet')
            ->assertSee('History Client')
            ->assertSee('Runsheet #' . $runsheet->id);

        $this->actingAs($driver)->get(route('driver.runsheets.history'))
            ->assertOk()
            ->assertSee('Historique des runsheets')
            ->assertSee('#' . $runsheet->id);

        $this->actingAs($driver)->get(route('driver.runsheets.show', $runsheet))
            ->assertOk()
            ->assertSee('History Client')
            ->assertSee('Runsheet #' . $runsheet->id);
    }

    public function test_driver_can_fetch_and_mark_his_notifications(): void
    {
        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $otherDriver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $firstNotification = AdminNotification::query()->create([
            'audience_user_id' => $driver->id,
            'audience_role' => 'livreur',
            'type' => 'delivered',
            'title' => 'Colis livre',
            'message' => 'Le colis DRV-NOTIF-001 a ete livre.',
            'barcode' => 'DRV-NOTIF-001',
            'order_status' => 'Livre',
            'color' => 'emerald',
            'icon' => 'ti ti-truck-delivery',
        ]);

        $secondNotification = AdminNotification::query()->create([
            'audience_user_id' => $driver->id,
            'audience_role' => 'livreur',
            'type' => 'pending',
            'title' => 'Colis en attente',
            'message' => 'Le colis DRV-NOTIF-002 est en attente.',
            'barcode' => 'DRV-NOTIF-002',
            'order_status' => 'En attente',
            'color' => 'blue',
            'icon' => 'ti ti-hourglass-empty',
        ]);

        AdminNotification::query()->create([
            'audience_user_id' => $otherDriver->id,
            'audience_role' => 'livreur',
            'type' => 'delivered',
            'title' => 'Autre livreur',
            'message' => 'Notification reservee a un autre livreur.',
            'barcode' => 'DRV-NOTIF-003',
            'order_status' => 'Livre',
            'color' => 'emerald',
            'icon' => 'ti ti-truck-delivery',
        ]);

        $this->actingAs($driver)
            ->getJson(route('driver.notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 2)
            ->assertJsonCount(2, 'notifications');

        $this->actingAs($driver)
            ->postJson(route('driver.notifications.mark-read', $firstNotification))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $this->assertNotNull($firstNotification->fresh()->read_at);
        $this->assertNull($secondNotification->fresh()->read_at);

        $this->actingAs($driver)
            ->postJson(route('driver.notifications.mark-all-read'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->assertNotNull($secondNotification->fresh()->read_at);
    }

    public function test_driver_current_runsheet_summary_is_scoped_to_the_active_runsheet(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $activeOrder = Order::factory()->create([
            'order_status' => IntegrationCatalogService::STATUS_IN_DEPOT,
            'external_barcode' => 'DRV-PORTAL-005',
            'total' => 420.00,
        ]);

        $historicOrder = Order::factory()->create([
            'order_status' => IntegrationCatalogService::STATUS_IN_DEPOT,
            'external_barcode' => 'DRV-PORTAL-006',
            'total' => 99.00,
        ]);

        $this->actingAs($admin)->post(route('admin.runsheets.store'), [
            'driver_id' => $driver->id,
            'order_ids' => [$activeOrder->id],
            'notes' => 'Runsheet active',
        ])->assertSessionHas('success', 'Runsheet ouverte avec succes.');

        $activeRunsheet = Runsheet::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.runsheets.store'), [
            'driver_id' => $driver->id,
            'order_ids' => [$historicOrder->id],
            'notes' => 'Runsheet historique',
        ])->assertSessionHas('success', 'Runsheet ouverte avec succes.');

        $historicRunsheet = Runsheet::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.runsheets.orders.status.update', [$historicRunsheet, $historicOrder]), [
            'order_status' => IntegrationCatalogService::STATUS_DELIVERED,
            'sub_status' => 'Livre plus tot',
        ])->assertSessionHas('success');

        $this->actingAs($admin)->post(route('admin.runsheets.close', $historicRunsheet))
            ->assertSessionHas('success', 'Runsheet fermee avec succes.');

        $historicOrder->forceFill([
            'updated_at' => now(),
        ])->save();

        $activeOrder->forceFill([
            'updated_at' => now()->subDay(),
        ])->save();

        /** @var DriverPortalService $portal */
        $portal = app(DriverPortalService::class);
        $payload = $portal->currentRunsheetData($driver->fresh());

        $this->assertSame($activeRunsheet->id, $payload['runsheet']?->id);
        $this->assertSame(1, $payload['summary']['total_orders']);
        $this->assertSame(1, $payload['summary']['remaining_orders']);
        $this->assertSame(420.0, $payload['summary']['orders_total_amount']);
        $this->assertSame(0.0, $payload['summary']['delivered_amount']);
    }

    public function test_driver_cannot_update_another_driver_runsheet(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $assignedDriver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $otherDriver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $order = Order::factory()->create([
            'order_status' => IntegrationCatalogService::STATUS_IN_DEPOT,
            'external_barcode' => 'DRV-PORTAL-003',
        ]);

        $this->actingAs($admin)->post(route('admin.runsheets.store'), [
            'driver_id' => $assignedDriver->id,
            'order_ids' => [$order->id],
        ])->assertSessionHas('success', 'Runsheet ouverte avec succes.');

        $runsheet = Runsheet::query()->latest('id')->firstOrFail();

        $this->actingAs($otherDriver)->post(route('driver.runsheets.orders.status.update', [$runsheet, $order]), [
            'order_status' => IntegrationCatalogService::STATUS_RETURN,
            'sub_status' => 'Client absent',
        ])->assertForbidden();
    }

    public function test_driver_route_map_uses_fast_local_data_without_browser_geocoding_calls(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $order = Order::factory()->create([
            'order_status' => IntegrationCatalogService::STATUS_IN_DEPOT,
            'external_barcode' => 'DRV-PORTAL-007',
            'client_name' => 'Carte Rapide',
            'address' => 'Rue Habib Bourguiba',
            'city' => 'Tunis',
            'latitude' => 36.8065,
            'longitude' => 10.1815,
        ]);

        $this->actingAs($admin)->post(route('admin.runsheets.store'), [
            'driver_id' => $driver->id,
            'order_ids' => [$order->id],
        ])->assertSessionHas('success', 'Runsheet ouverte avec succes.');

        $this->actingAs($driver)->get(route('driver.route-map'))
            ->assertOk()
            ->assertSee('Carte de votre tournee')
            ->assertSee('Carte Rapide')
            ->assertDontSee('nominatim.openstreetmap.org')
            ->assertDontSee('sleep(1100)');
    }
}
