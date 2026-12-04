<?php

namespace Tests\Feature;

use App\Models\Depot;
use App\Models\Order;
use App\Models\TransferDiscrepancy;
use App\Models\TransferLoading;
use App\Models\TransferManifest;
use App\Models\TransferScanSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_run_transfer_flow_with_wrong_lot_and_missing_detection(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $sousseDepot = Depot::query()->create([
            'name' => 'Depot Sousse',
            'code' => 'SOU',
            'region' => 'Sousse',
            'location' => 'Sousse',
            'status' => 'active',
            'is_default' => true,
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_name' => 'Chef Sousse',
        ]);

        $sfaxDepot = Depot::query()->create([
            'name' => 'Depot Sfax',
            'code' => 'SFX',
            'region' => 'Sfax',
            'location' => 'Sfax',
            'status' => 'active',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_name' => 'Chef Sfax',
        ]);

        $firstSfaxOrder = Order::factory()->create([
            'city' => 'Sfax',
            'current_depot' => $sousseDepot->displayLabel(),
            'order_status' => 'Au dépôt',
            'payment_status' => 'Non payé',
        ]);

        $secondSfaxOrder = Order::factory()->create([
            'city' => 'Sfax',
            'current_depot' => $sousseDepot->displayLabel(),
            'order_status' => 'Au dépôt',
            'payment_status' => 'Non payé',
        ]);

        $wrongDestinationOrder = Order::factory()->create([
            'city' => 'Medenine',
            'current_depot' => $sousseDepot->displayLabel(),
            'order_status' => 'Au dépôt',
            'payment_status' => 'Non payé',
        ]);

        $this->actingAs($admin)->post(route('admin.transfers.manifests.store'), [
            'origin_depot_id' => $sousseDepot->id,
            'manifest_type' => 'delivery',
            'destination_name' => 'Sfax',
            'manifest_date' => now()->toDateString(),
        ])->assertRedirect();

        $manifest = TransferManifest::query()->firstOrFail();

        $this->actingAs($admin)->post(route('admin.transfers.sessions.store'), [
            'manifest_id' => $manifest->id,
            'depot_id' => $sousseDepot->id,
        ])->assertRedirect();

        $session = TransferScanSession::query()->firstOrFail();

        $this->actingAs($admin)->post(route('admin.transfers.sessions.scan', $session->id), [
            'scanned_value' => (string) $firstSfaxOrder->id,
        ])->assertSessionHas('success');

        $this->actingAs($admin)->post(route('admin.transfers.sessions.scan', $session->id), [
            'scanned_value' => (string) $secondSfaxOrder->id,
        ])->assertSessionHas('success');

        $this->actingAs($admin)->post(route('admin.transfers.sessions.scan', $session->id), [
            'scanned_value' => (string) $wrongDestinationOrder->id,
        ])->assertSessionHas('error');

        $this->assertDatabaseHas('transfer_discrepancies', [
            'order_id' => $wrongDestinationOrder->id,
            'discrepancy_type' => 'wrong_lot',
        ]);

        $this->actingAs($admin)->post(route('admin.transfers.loadings.store'), [
            'depot_id' => $sousseDepot->id,
            'source_depot_id' => $sousseDepot->id,
            'manifest_id' => $manifest->id,
            'driver_name' => 'Khaled Marzouki',
            'driver_cin' => '08345678',
            'truck_registration' => '155 TUN 2019',
            'departure_date' => now()->toDateString(),
        ])->assertRedirect();

        $loading = TransferLoading::query()->firstOrFail();
        $this->assertSame(2, (int) $loading->total_loaded);

        $this->actingAs($admin)->post(route('admin.transfers.unloading.scan', $loading->id), [
            'scanned_value' => (string) $firstSfaxOrder->id,
        ])->assertSessionHas('success');

        $firstSfaxOrder->refresh();
        $this->assertSame($sfaxDepot->displayLabel(), $firstSfaxOrder->current_depot);
        $this->assertSame('Au dépôt', $firstSfaxOrder->order_status);

        $this->actingAs($admin)->post(route('admin.transfers.unloading.finalize', $loading->id))
            ->assertSessionHas('success');

        $loading->refresh();
        $manifest->refresh();
        $firstSfaxOrder->refresh();
        $secondSfaxOrder->refresh();

        $this->assertSame('arrived', $loading->status);
        $this->assertSame('closed', $manifest->status);
        $this->assertSame(1, (int) $loading->total_unloaded);
        $this->assertSame($sfaxDepot->displayLabel(), $firstSfaxOrder->current_depot);
        $this->assertSame('Au dépôt', $firstSfaxOrder->order_status);

        $this->assertDatabaseHas('transfer_discrepancies', [
            'order_id' => $secondSfaxOrder->id,
            'transfer_loading_id' => $loading->id,
            'discrepancy_type' => 'missing',
            'investigation_status' => 'investigating',
        ]);

        $this->assertDatabaseHas('order_histories', [
            'order_id' => $secondSfaxOrder->id,
            'action' => 'transfer_missing',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.transfers.traceability.index', ['q' => $secondSfaxOrder->id]))
            ->assertOk()
            ->assertSee('Timeline')
            ->assertSee('Colis manquant au dechargement');
    }

    public function test_chef_stock_can_open_transfer_pages_from_depot_sidebar(): void
    {
        $chef = User::factory()->create([
            'role' => 'chef_stock',
            'status' => 'active',
        ]);

        $managedDepot = Depot::query()->create([
            'name' => 'Depot Sousse Central',
            'code' => 'SOU1',
            'region' => 'Sousse',
            'location' => 'Sousse',
            'status' => 'active',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_user_id' => $chef->id,
            'responsible_name' => $chef->name,
        ]);

        $managedDepot->drivers()->syncWithoutDetaching([$chef->id]);

        $response = $this->actingAs($chef)->get(route('admin.transfers.manifests.index', [
            'depot_id' => $managedDepot->id,
        ]));

        $response->assertOk();
        $response->assertSee('Lots de transfert');
        $response->assertSee('Session scan');
        $response->assertSeeText('Ecarts & pertes');
    }

    public function test_chef_stock_with_legacy_attendance_only_scope_can_still_access_transfer_module(): void
    {
        $chef = User::factory()->create([
            'role' => 'chef_stock',
            'status' => 'active',
            'access_scopes' => ['attendance'],
        ]);

        $managedDepot = Depot::query()->create([
            'name' => 'Dépôt Wassili Route',
            'code' => 'IZO-LEGACY',
            'region' => 'Sousse',
            'location' => 'Sousse',
            'status' => 'active',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_user_id' => $chef->id,
            'responsible_name' => $chef->name,
        ]);

        $response = $this->actingAs($chef)->get(route('admin.transfers.manifests.index', [
            'depot_id' => $managedDepot->id,
        ]));

        $response->assertOk();
        $response->assertSee('Lots de transfert');
    }

    public function test_non_hub_manifest_page_offers_final_destinations_without_second_lot_copy(): void
    {
        $chef = User::factory()->create([
            'role' => 'chef_stock',
            'status' => 'active',
        ]);

        Depot::query()->create([
            'name' => 'Depot Sousse',
            'code' => 'SOU',
            'region' => 'Sousse',
            'location' => 'Sousse',
            'status' => 'active',
            'is_default' => true,
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_name' => 'Chef Sousse',
        ]);

        $tunisDepot = Depot::query()->create([
            'name' => 'Wassili depot2',
            'code' => 'IZO-2',
            'region' => 'Tunis',
            'location' => 'Tunis',
            'status' => 'active',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_user_id' => $chef->id,
            'responsible_name' => 'Chef Tunis',
        ]);

        $response = $this->actingAs($chef)->get(route('admin.transfers.manifests.index', [
            'depot_id' => $tunisDepot->id,
        ]));

        $response->assertOk();
        $response->assertSee('Depart du lot : <span id="originRoutingCityLabel">IZO-2 - Wassili depot2</span>', false);
        $response->assertSeeText('Choisir la destination finale');
        $response->assertSeeText('Sfax');
        $response->assertSeeText('Nabeul');
        $response->assertSeeText('Kairouan');
        $response->assertSeeText('Le passage par Sousse sera automatique');
        $response->assertDontSeeText('Un second lot sera cree');
        $response->assertDontSeeText('leg 2 depuis hub');
        $response->assertDontSee('value="Kairouan" selected', false);
    }

    public function test_non_hub_delivery_manifest_keeps_final_destination_in_single_lot(): void
    {
        $chef = User::factory()->create([
            'role' => 'chef_stock',
            'status' => 'active',
        ]);

        Depot::query()->create([
            'name' => 'Depot Sousse',
            'code' => 'SOU',
            'region' => 'Sousse',
            'location' => 'Sousse',
            'status' => 'active',
            'is_default' => true,
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_name' => 'Chef Sousse',
        ]);

        $tunisDepot = Depot::query()->create([
            'name' => 'Wassili depot2',
            'code' => 'IZO-2',
            'region' => 'Tunis',
            'location' => 'Tunis',
            'status' => 'active',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_user_id' => $chef->id,
            'responsible_name' => 'Chef Tunis',
        ]);

        $kairouanDepot = Depot::query()->create([
            'name' => 'Depot Kairouan',
            'code' => 'KRN',
            'region' => 'Kairouan',
            'location' => 'Kairouan',
            'status' => 'active',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_name' => 'Chef Kairouan',
        ]);

        Order::factory()->create([
            'city' => 'Kairouan',
            'current_depot' => $tunisDepot->displayLabel(),
            'order_status' => 'Au depot',
            'payment_status' => 'Non paye',
        ]);

        $this->actingAs($chef)->post(route('admin.transfers.manifests.store'), [
            'depot_id' => $tunisDepot->id,
            'origin_depot_id' => $tunisDepot->id,
            'manifest_type' => 'delivery',
            'destination_name' => 'Kairouan',
            'manifest_date' => now()->toDateString(),
        ])->assertRedirect();

        $manifest = TransferManifest::query()->latest('id')->firstOrFail();
        $this->assertSame('delivery', $manifest->manifest_type);
        $this->assertSame('Kairouan', $manifest->destination_name);
        $this->assertSame($kairouanDepot->id, $manifest->destination_depot_id);
        $this->assertSame(1, (int) $manifest->target_parcels);
    }

    public function test_admin_transfer_manifest_page_stays_in_global_view(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        Depot::query()->create([
            'name' => 'Depot Sousse',
            'code' => 'SOU',
            'region' => 'Sousse',
            'location' => 'Sousse',
            'status' => 'active',
            'is_default' => true,
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_name' => 'Chef Sousse',
        ]);

        Depot::query()->create([
            'name' => 'Wassili depot2',
            'code' => 'IZO-2',
            'region' => 'Tunis',
            'location' => 'Tunis',
            'status' => 'active',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_name' => 'Chef Tunis',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.transfers.manifests.index'));

        $response->assertOk();
        $response->assertSeeText('Tous les depots');
        $response->assertSeeText('Vue admin globale');
    }

    public function test_print_manifest_uses_plain_layout_with_qr_barcode_and_transfer_label(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $sousseDepot = Depot::query()->create([
            'name' => 'Depot Sousse',
            'code' => 'SOU',
            'region' => 'Sousse',
            'location' => 'Sousse',
            'status' => 'active',
            'is_default' => true,
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_name' => 'Chef Sousse',
        ]);

        $originDepot = Depot::query()->create([
            'name' => 'Wassili depot2',
            'code' => 'IZO-2',
            'region' => 'Tunis',
            'location' => 'Tunis',
            'status' => 'active',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_name' => 'Chef Tunis',
        ]);

        $manifest = TransferManifest::query()->create([
            'number' => 'MNF-TEST',
            'manifest_type' => 'delivery',
            'origin_depot_id' => $originDepot->id,
            'destination_depot_id' => $sousseDepot->id,
            'destination_name' => 'Nabeul',
            'status' => 'planned',
            'manifest_date' => now()->toDateString(),
            'target_parcels' => 0,
            'total_parcels' => 0,
            'bags_count' => 1,
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.transfers.manifests.print', $manifest->id));

        $response->assertOk();
        $response->assertSeeText('TRANSFERT LIVRAISON');
        $response->assertSeeText('IZO-2 - Wassili depot2 -> Sousse -> Nabeul');
        $response->assertSee('<svg', false);
        $response->assertDontSee('linear-gradient(135deg,#2e2161,#4f46e5)', false);
    }

    public function test_return_manifest_is_forced_to_sousse_and_rejects_non_return_orders_with_clear_message(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        Depot::query()->create([
            'name' => 'Depot Sousse',
            'code' => 'SOU',
            'region' => 'Sousse',
            'location' => 'Sousse',
            'status' => 'active',
            'is_default' => true,
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_name' => 'Chef Sousse',
        ]);

        $nabeulDepot = Depot::query()->create([
            'name' => 'Depot Nabeul',
            'code' => 'NBL',
            'region' => 'Nabeul',
            'location' => 'Nabeul',
            'status' => 'active',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_name' => 'Chef Nabeul',
        ]);

        $order = Order::factory()->create([
            'city' => 'Nabeul',
            'current_depot' => $nabeulDepot->displayLabel(),
            'order_status' => 'Au dÃ©pÃ´t',
            'payment_status' => 'Non payÃ©',
        ]);

        $this->actingAs($admin)->post(route('admin.transfers.manifests.store'), [
            'origin_depot_id' => $nabeulDepot->id,
            'manifest_type' => 'return',
            'destination_name' => 'Nabeul',
            'manifest_date' => now()->toDateString(),
        ])->assertRedirect();

        $manifest = TransferManifest::query()->latest('id')->firstOrFail();
        $this->assertSame('return', $manifest->manifest_type);
        $this->assertSame('Sousse', $manifest->destination_name);

        $this->actingAs($admin)->post(route('admin.transfers.sessions.store'), [
            'manifest_id' => $manifest->id,
        ])->assertRedirect();

        $session = TransferScanSession::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.transfers.sessions.scan', $session->id), [
            'scanned_value' => (string) $order->id,
        ])->assertSessionHas('error', function (string $message): bool {
            return str_contains($message, 'n est pas en retour');
        });

        $this->assertDatabaseHas('transfer_scan_events', [
            'transfer_scan_session_id' => $session->id,
            'order_id' => $order->id,
            'result' => 'error',
            'actual_destination' => 'Nabeul',
        ]);
    }
}
