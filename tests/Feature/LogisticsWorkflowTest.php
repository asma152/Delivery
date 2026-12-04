<?php

namespace Tests\Feature;

use App\Models\Depot;
use App\Models\Order;
use App\Models\Runsheet;
use App\Models\StockRule;
use App\Models\User;
use App\Services\Integrations\IntegrationCatalogService;
use App\Services\Orders\OrderWorkflowService;
use App\Services\Stock\StockWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LogisticsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_rule_is_normalized_to_depot_workflow(): void
    {
        StockRule::query()
            ->where('key', 'add-to-stock')
            ->update([
                'allowed_statuses' => ['En attente', 'Au dépôt'],
                'requires_depot' => false,
                'target_status' => 'En livraison',
            ]);

        $rule = app(StockWorkflowService::class)->stockRule();

        $this->assertSame(['En attente'], $rule->allowed_statuses);
        $this->assertTrue($rule->requires_depot);
        $this->assertSame('Au dépôt', $rule->target_status);
    }

    public function test_unknown_stock_scan_is_rejected_and_unknown_package_table_is_absent(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $depot = Depot::query()->where('status', 'active')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('admin.stock.scan'), [
            'barcode' => 'UNKNOWN-BARCODE-001',
            'depot_id' => $depot->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas(
            'error',
            "Cette commande n'existe pas dans le systeme. Veuillez verifier le barcode ou contacter l'expediteur."
        );

        $this->assertFalse(Schema::hasTable('stock_packages'));
    }

    public function test_stock_confirmation_moves_pending_order_to_depot_and_logs_history(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $depot = Depot::query()->where('status', 'active')->firstOrFail();

        $order = Order::factory()->create([
            'order_status' => 'En attente',
            'external_barcode' => 'BAR-DEPOT-1001',
            'current_depot' => 'Initial Depot',
        ]);

        $this->actingAs($admin)->post(route('admin.stock.scan'), [
            'barcode' => $order->external_barcode,
            'depot_id' => $depot->id,
        ])->assertSessionHas('success', 'Commande ajoutee a la file depot.');

        $this->actingAs($admin)->post(route('admin.stock.confirm'), [
            'depot_id' => $depot->id,
        ])->assertSessionHas('success', 'Commandes ajoutees au depot avec succes.');

        $order->refresh();

        $this->assertSame('Au dépôt', $order->order_status);


        $this->assertSame('Au dépôt', $order->order_status);
        $this->assertSame($depot->displayLabel(), $order->current_depot);

        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'action' => 'stock_received',
            'actor_id' => $admin->id,
        ]);
    }

    public function test_stock_scan_rejects_order_already_at_depot(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $depot = Depot::query()->where('status', 'active')->firstOrFail();

        $order = Order::factory()->create([
            'order_status' => IntegrationCatalogService::STATUS_IN_DEPOT,
            'external_barcode' => 'BAR-DEPOT-2002',
        ]);

        $this->actingAs($admin)->post(route('admin.stock.scan'), [
            'barcode' => $order->external_barcode,
            'depot_id' => $depot->id,
        ])->assertSessionHas('error', 'Cette commande est deja au depot.');
    }

    public function test_stock_scan_rejects_order_already_in_active_runsheet(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $depot = Depot::query()->where('status', 'active')->firstOrFail();

        $order = Order::factory()->create([
            'order_status' => 'Au dépôt',
            'external_barcode' => 'BAR-RUN-3003',
        ]);

        $runsheet = Runsheet::create([
            'status' => 'open',
            'driver_id' => $driver->id,
            'opened_by' => $admin->id,
            'opened_at' => now(),
        ]);

        $runsheet->orders()->attach($order->id);

        $this->actingAs($admin)->post(route('admin.stock.scan'), [
            'barcode' => $order->external_barcode,
            'depot_id' => $depot->id,
        ])->assertSessionHas('error', 'Cette commande est deja dans une runsheet active.');
    }

    public function test_runsheet_creation_moves_order_to_delivery_and_logs_history(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $order = Order::factory()->create([
            'order_status' => 'Au dépôt',
            'external_barcode' => 'BAR-RUN-4004',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.runsheets.store'), [
            'driver_id' => $driver->id,
            'order_ids' => [$order->id],
            'notes' => 'Tournee du matin',
        ]);

        $response->assertRedirect(route('admin.runsheets.index'));
        $response->assertSessionHas('success', 'Runsheet ouverte avec succes.');

        $order->refresh();

        $this->assertSame('En livraison', $order->order_status);
        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'action' => 'runsheet_assigned',
            'actor_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('order_runsheet', [
            'order_id' => $order->id,
        ]);
    }

    public function test_open_runsheet_can_receive_more_orders_and_move_them_to_delivery(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $firstOrder = Order::factory()->create([
            'order_status' => 'Au dépôt',
            'external_barcode' => 'BAR-RUN-5005',
        ]);

        $secondOrder = Order::factory()->create([
            'order_status' => 'Au dépôt',
            'external_barcode' => 'BAR-RUN-5006',
        ]);

        $this->actingAs($admin)->post(route('admin.runsheets.store'), [
            'driver_id' => $driver->id,
            'order_ids' => [$firstOrder->id],
        ])->assertSessionHas('success', 'Runsheet ouverte avec succes.');

        $runsheet = Runsheet::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.runsheets.orders.store', $runsheet), [
            'order_ids' => [$secondOrder->id],
        ])->assertSessionHas('success', 'Commandes ajoutees a la runsheet avec succes.');

        $secondOrder->refresh();

        $this->assertSame('En livraison', $secondOrder->order_status);
        $this->assertDatabaseHas('order_runsheet', [
            'runsheet_id' => $runsheet->id,
            'order_id' => $secondOrder->id,
        ]);
        $this->assertDatabaseHas('order_histories', [
            'order_id' => $secondOrder->id,
            'action' => 'runsheet_added',
            'actor_id' => $admin->id,
        ]);
    }

    public function test_open_runsheet_can_be_reassigned_to_another_driver(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $firstDriver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $secondDriver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $order = Order::factory()->create([
            'order_status' => 'Au dépôt',
        ]);

        $this->actingAs($admin)->post(route('admin.runsheets.store'), [
            'driver_id' => $firstDriver->id,
            'order_ids' => [$order->id],
        ])->assertSessionHas('success', 'Runsheet ouverte avec succes.');

        $runsheet = Runsheet::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.runsheets.driver.update', $runsheet), [
            'driver_id' => $secondDriver->id,
        ])->assertSessionHas('success', 'Livreur de la runsheet mis a jour.');

        $runsheet->refresh();

        $this->assertSame($secondDriver->id, $runsheet->driver_id);
        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'action' => 'runsheet_driver_changed',
            'actor_id' => $admin->id,
        ]);
    }

    public function test_closed_runsheet_can_be_reopened(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $order = Order::factory()->create([
            'order_status' => 'Au dépôt',
        ]);

        $this->actingAs($admin)->post(route('admin.runsheets.store'), [
            'driver_id' => $driver->id,
            'order_ids' => [$order->id],
        ])->assertSessionHas('success', 'Runsheet ouverte avec succes.');

        $runsheet = Runsheet::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.runsheets.orders.status.update', [$runsheet, $order]), [
            'order_status' => IntegrationCatalogService::STATUS_DELIVERED,
        ])->assertSessionHas('success', 'Resultat terrain enregistre avec succes.');

        $this->actingAs($admin)->post(route('admin.runsheets.close', $runsheet))
            ->assertSessionHas('success', 'Runsheet fermee avec succes.');

        $runsheet->refresh();
        $this->assertSame('closed', $runsheet->status);

        $this->actingAs($admin)->post(route('admin.runsheets.reopen', $runsheet))
            ->assertSessionHas('success', 'Runsheet rouverte avec succes.');

        $runsheet->refresh();

        $this->assertSame('open', $runsheet->status);
        $this->assertNull($runsheet->closed_at);
        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'action' => 'runsheet_reopened',
            'actor_id' => $admin->id,
        ]);
    }

    public function test_open_runsheet_can_record_terrain_result_on_an_order(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $order = Order::factory()->create([
            'order_status' => 'Au dÃ©pÃ´t',
            'order_status' => IntegrationCatalogService::STATUS_IN_DEPOT,
            'external_barcode' => 'BAR-RUN-OUTCOME-01',
        ]);

        $this->actingAs($admin)->post(route('admin.runsheets.store'), [
            'driver_id' => $driver->id,
            'order_ids' => [$order->id],
        ])->assertSessionHas('success', 'Runsheet ouverte avec succes.');

        $runsheet = Runsheet::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.runsheets.orders.status.update', [$runsheet, $order]), [
            'order_status' => 'LivrÃ©',
            'order_status' => IntegrationCatalogService::STATUS_DELIVERED,
        ])->assertSessionHas('success', 'Resultat terrain enregistre avec succes.');

        $order->refresh();
        /*

        $this->assertSame('LivrÃ©', $order->order_status);
        */
        $this->assertSame(IntegrationCatalogService::STATUS_DELIVERED, $order->order_status);
        $this->assertNotNull($order->sub_status);
        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'action' => 'runsheet_outcome_updated',
            'actor_id' => $admin->id,
        ]);
    }

    public function test_closed_runsheet_rejects_terrain_result_updates(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $order = Order::factory()->create([
            'order_status' => 'Au dÃ©pÃ´t',
            'order_status' => IntegrationCatalogService::STATUS_IN_DEPOT,
            'external_barcode' => 'BAR-RUN-OUTCOME-02',
        ]);

        $this->actingAs($admin)->post(route('admin.runsheets.store'), [
            'driver_id' => $driver->id,
            'order_ids' => [$order->id],
        ])->assertSessionHas('success', 'Runsheet ouverte avec succes.');

        $runsheet = Runsheet::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.runsheets.orders.status.update', [$runsheet, $order]), [
            'order_status' => IntegrationCatalogService::STATUS_DELIVERED,
        ])->assertSessionHas('success', 'Resultat terrain enregistre avec succes.');

        $this->actingAs($admin)->post(route('admin.runsheets.close', $runsheet))
            ->assertSessionHas('success', 'Runsheet fermee avec succes.');

        $this->actingAs($admin)->post(route('admin.runsheets.orders.status.update', [$runsheet, $order]), [
            'order_status' => 'Retour',
            'sub_status' => 'Client absent',
        ])->assertSessionHas('error', 'Seules les runsheets ouvertes peuvent traiter un resultat terrain.');

        $order->refresh();

        $this->assertSame(IntegrationCatalogService::STATUS_DELIVERED, $order->order_status);
    }

    public function test_runsheet_show_page_loads_with_management_sections(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $order = Order::factory()->create([
            'order_status' => 'Au dépôt',
        ]);

        $this->actingAs($admin)->post(route('admin.runsheets.store'), [
            'driver_id' => $driver->id,
            'order_ids' => [$order->id],
        ])->assertSessionHas('success', 'Runsheet ouverte avec succes.');

        $runsheet = Runsheet::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.runsheets.show', $runsheet))
            ->assertOk()
            ->assertSee('Runsheet #' . $runsheet->id)
            ->assertSee('Ajouter des commandes');
    }

    public function test_default_depot_cleanup_keeps_only_main_seeded_depot(): void
    {
        $this->assertDatabaseHas('depots', [
            'code' => 'IZO-1',
            'is_default' => true,
        ]);

        $this->assertDatabaseMissing('depots', [
            'code' => 'IZO-2',
        ]);

        $this->assertDatabaseMissing('depots', [
            'code' => 'IZO-3',
        ]);
    }

    public function test_admin_can_create_update_and_delete_depot(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $mainDepot = Depot::query()->where('code', 'IZO-1')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.stock.depots.store'), [
            'name' => 'Depot Nord',
            'code' => 'IZO-9',
            'location' => 'Ariana Nord',
            'responsible_name' => 'Responsable Nord',
            'responsible_phone' => '22112233',
            'responsible_email' => 'nord@izo.tn',
            'status' => 'active',
            'is_default' => '0',
        ])->assertSessionHas('success', 'Depot ajoute avec succes.');

        $extraDepot = Depot::query()->where('code', 'IZO-9')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.stock.depots.update', $extraDepot), [
            'name' => 'Depot Nord Premium',
            'code' => 'IZO-9',
            'location' => 'Ariana Centre',
            'responsible_name' => 'Responsable Nord',
            'responsible_phone' => '22112233',
            'responsible_email' => 'nord@izo.tn',
            'status' => 'active',
            'is_default' => '1',
        ])->assertSessionHas('success', 'Depot mis a jour.');

        $extraDepot->refresh();
        $mainDepot->refresh();

        $this->assertSame('Depot Nord Premium', $extraDepot->name);
        $this->assertTrue($extraDepot->is_default);
        $this->assertFalse($mainDepot->is_default);

        $order = Order::factory()->create([
            'current_depot' => $extraDepot->displayLabel(),
        ]);

        $this->actingAs($admin)->delete(route('admin.stock.depots.destroy', $extraDepot))
            ->assertSessionHas('success', 'Depot supprime avec succes.');

        $order->refresh();
        $mainDepot->refresh();

        $this->assertDatabaseMissing('depots', [
            'code' => 'IZO-9',
        ]);
        $this->assertSame($mainDepot->displayLabel(), $order->current_depot);
        $this->assertTrue($mainDepot->is_default);
    }

    public function test_shipper_creation_assigns_matching_depots_from_city_and_stores_identity_proof(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $mainDepot = Depot::query()->where('code', 'IZO-1')->firstOrFail();
        $mainDepot->update([
            'location' => 'Tunis',
            'delivery_zone' => 'Tunis,Sousse',
        ]);

        $secondDepot = Depot::query()->create([
            'name' => 'Depot Lac',
            'code' => 'IZO-8',
            'location' => 'Lac 1',
            'region' => 'Tunis',
            'delivery_zone' => 'Tunis,Ariana',
            'status' => 'active',
            'is_default' => false,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.shippers.store'), [
            'name' => 'Shipper Demo',
            'email' => 'shipper-demo@example.com',
            'phone' => '12345678',
            'address' => 'Centre Urbain Nord',
            'city' => 'Tunis',
            'cin' => '12345678',
            'vat_number' => '1234567',
            'shipper_extra_fee' => '3.5',
            'status' => 'active',
            'delivered_rate' => '10',
            'returned_rate' => '4',
            'tax_rate' => '1',
            'governorate_delivery_rates' => [
                'Tunis' => '12.5',
                'Sousse' => '11',
            ],
            'governorate_return_rates' => [
                'Tunis' => '5.5',
            ],
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'shipper_identity_document' => UploadedFile::fake()->image('cin.jpg'),
        ]);

        $shipper = User::query()->where('email', 'shipper-demo@example.com')->firstOrFail();

        $response->assertRedirect(route('admin.shippers.edit', $shipper));
        $response->assertSessionHas('success');

        $this->assertSame('expediteur', $shipper->role);
        $this->assertSame('Tunis', $shipper->city);
        $this->assertNotNull($shipper->shipper_identity_document_path);
        Storage::disk('public')->assertExists($shipper->shipper_identity_document_path);
        $this->assertSame(12.5, (float) data_get($shipper->governorate_delivery_rates, 'Tunis'));
        $this->assertSame(5.5, (float) data_get($shipper->governorate_return_rates, 'Tunis'));
        $this->assertEqualsCanonicalizing(
            [$mainDepot->id, $secondDepot->id],
            $shipper->depots()->pluck('depots.id')->all()
        );
    }

    public function test_order_creation_uses_governorate_specific_shipper_rates_when_available(): void
    {
        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Tarif Geo',
            'delivered_rate' => 8,
            'returned_rate' => 4,
            'governorate_delivery_rates' => ['Sousse' => 13.5],
            'governorate_return_rates' => ['Sousse' => 6.25],
        ]);

        $order = app(OrderWorkflowService::class)->create([
            'shipper_id' => $shipper->id,
            'client_name' => 'Client Gouvernorat',
            'phone' => '22112211',
            'city' => 'Sousse',
            'address' => 'Centre ville',
            'quantity' => 1,
            'total' => 99,
            'package_count' => 1,
            'items_count' => 1,
            'content' => 'Colis test',
            'package_type' => 'Petit',
            'notes' => null,
            'private_note' => null,
            'external_barcode' => null,
            'allow_open' => false,
            'fragile' => false,
            'free_delivery' => false,
            'multi_package' => false,
        ]);

        $this->assertSame(13.5, (float) $order->shipper_delivered_rate);
        $this->assertSame(6.25, (float) $order->shipper_returned_rate);
    }
}
