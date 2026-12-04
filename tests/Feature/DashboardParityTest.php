<?php

namespace Tests\Feature;

use App\Models\Depot;
use App\Models\Integration;
use App\Models\IntegrationOperation;
use App\Models\Order;
use App\Models\PaymentOperation;
use App\Models\ReturnOperation;
use App\Models\Runsheet;
use App\Models\User;
use App\Services\Cash\DepotCashRegisterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_depot_dashboard_counts_orders_saved_with_display_label_and_legacy_name(): void
    {
        $manager = User::factory()->create([
            'role' => 'chef_stock',
        ]);

        $depot = Depot::query()->create([
            'name' => 'Wassili depot2',
            'code' => 'IZO-2',
            'location' => 'Kairouan',
            'status' => 'active',
            'responsible_user_id' => $manager->id,
        ]);

        Order::factory()->create([
            'current_depot' => $depot->displayLabel(),
            'order_status' => 'En attente',
        ]);

        Order::factory()->create([
            'current_depot' => $depot->name,
            'order_status' => 'Au dépôt',
        ]);

        Order::factory()->create([
            'current_depot' => 'IZO-1 - Dépôt Wassili Route',
            'order_status' => 'En attente',
        ]);

        $this->actingAs($manager)->get(route('admin.depot-dashboard'))
            ->assertOk()
            ->assertViewHas('stats', function (array $stats): bool {
                return $stats['total_pickups'] === 2
                    && $stats['pending'] === 1
                    && $stats['at_depot'] === 1;
            });
    }

    public function test_admin_depot_dashboard_keeps_global_counts_even_if_linked_to_one_depot(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $depotTwo = Depot::query()->create([
            'name' => 'Wassili depot2',
            'code' => 'ADM-2',
            'location' => 'Kairouan',
            'status' => 'active',
            'responsible_user_id' => $admin->id,
        ]);

        $depotOne = Depot::query()->create([
            'name' => 'Wassili depot1',
            'code' => 'ADM-1',
            'location' => 'Tunis',
            'status' => 'active',
        ]);

        Order::factory()->create([
            'current_depot' => $depotTwo->displayLabel(),
            'order_status' => 'En attente',
        ]);

        Order::factory()->create([
            'current_depot' => $depotOne->displayLabel(),
            'order_status' => 'Au dÃ©pÃ´t',
        ]);

        $this->actingAs($admin)->get(route('admin.depot-dashboard'))
            ->assertOk()
            ->assertSeeText('Tous les depots')
            ->assertViewHas('selectedDepot', null)
            ->assertViewHas('stats', fn (array $stats): bool => $stats['total_pickups'] === 2);
    }

    public function test_chef_stock_dashboard_cash_total_counts_only_delivered_cash_orders(): void
    {
        $manager = User::factory()->create([
            'role' => 'chef_stock',
            'status' => 'active',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $depot = Depot::query()->create([
            'name' => 'Depot Cash Chef',
            'code' => 'CASH-C',
            'location' => 'Sousse',
            'status' => 'active',
            'responsible_user_id' => $manager->id,
        ]);

        $depot->drivers()->syncWithoutDetaching([$driver->id]);

        $runsheet = Runsheet::query()->create([
            'status' => 'open',
            'driver_id' => $driver->id,
            'opened_by' => $manager->id,
            'opened_at' => now(),
        ]);

        $delivered = Order::factory()->create([
            'current_depot' => $depot->displayLabel(),
            'order_status' => 'Livré',
            'payment_method' => 'cash',
            'payment_status' => 'Non payé',
            'total' => 120,
        ]);

        $inDelivery = Order::factory()->create([
            'current_depot' => $depot->displayLabel(),
            'order_status' => 'En livraison',
            'payment_method' => 'cash',
            'payment_status' => 'Non payé',
            'total' => 80,
        ]);

        $runsheet->orders()->attach([$delivered->id, $inDelivery->id]);

        $this->actingAs($manager)->get(route('admin.depot-dashboard'))
            ->assertOk()
            ->assertViewHas('cashRegister', function ($cashRegister): bool {
                return $cashRegister !== null
                    && (float) $cashRegister->total_expected === 120.0
                    && (int) $cashRegister->entries->sum('parcels_count') === 1;
            });
    }

    public function test_magasinier_dashboard_cash_total_counts_only_delivered_cash_orders(): void
    {
        $manager = User::factory()->create([
            'role' => 'chef_stock',
            'status' => 'active',
        ]);

        $magasinier = User::factory()->create([
            'role' => 'magasinier',
            'status' => 'active',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $depot = Depot::query()->create([
            'name' => 'Depot Cash Mag',
            'code' => 'CASH-M',
            'location' => 'Sfax',
            'status' => 'active',
            'responsible_user_id' => $manager->id,
        ]);

        $depot->drivers()->syncWithoutDetaching([$magasinier->id, $driver->id]);

        $runsheet = Runsheet::query()->create([
            'status' => 'open',
            'driver_id' => $driver->id,
            'opened_by' => $manager->id,
            'opened_at' => now(),
        ]);

        $delivered = Order::factory()->create([
            'current_depot' => $depot->displayLabel(),
            'order_status' => 'Livré',
            'payment_method' => 'cash',
            'payment_status' => 'Non payé',
            'total' => 95,
        ]);

        $inDelivery = Order::factory()->create([
            'current_depot' => $depot->displayLabel(),
            'order_status' => 'En livraison',
            'payment_method' => 'cash',
            'payment_status' => 'Non payé',
            'total' => 40,
        ]);

        $runsheet->orders()->attach([$delivered->id, $inDelivery->id]);

        $this->actingAs($magasinier)->get(route('admin.depot-dashboard'))
            ->assertOk()
            ->assertViewHas('cashRegister', function ($cashRegister): bool {
                return $cashRegister !== null
                    && (float) $cashRegister->total_expected === 95.0
                    && (int) $cashRegister->entries->sum('parcels_count') === 1;
            });
    }

    public function test_chef_stock_dashboard_prefers_managed_depot_cash_register_over_other_attached_depots(): void
    {
        $manager = User::factory()->create([
            'role' => 'chef_stock',
            'status' => 'active',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $otherDepot = Depot::query()->create([
            'name' => 'Depot Ancien',
            'code' => 'OLD-1',
            'location' => 'Tunis',
            'status' => 'active',
        ]);

        $managedDepot = Depot::query()->create([
            'name' => 'Depot Responsable',
            'code' => 'MNG-2',
            'location' => 'Kairouan',
            'status' => 'active',
            'responsible_user_id' => $manager->id,
        ]);

        $otherDepot->drivers()->syncWithoutDetaching([$manager->id]);
        $managedDepot->drivers()->syncWithoutDetaching([$driver->id]);

        $runsheet = Runsheet::query()->create([
            'status' => 'open',
            'driver_id' => $driver->id,
            'opened_by' => $manager->id,
            'opened_at' => now(),
        ]);

        $delivered = Order::factory()->create([
            'current_depot' => $managedDepot->displayLabel(),
            'order_status' => 'LivrÃ©',
            'payment_method' => 'cash',
            'payment_status' => 'Non payÃ©',
            'total' => 150,
        ]);

        $runsheet->orders()->attach($delivered->id);

        $this->actingAs($manager)->get(route('admin.depot-dashboard'))
            ->assertOk()
            ->assertViewHas('selectedDepot', fn ($selectedDepot): bool => (int) $selectedDepot?->id === (int) $managedDepot->id)
            ->assertViewHas('cashRegister', function ($cashRegister) use ($managedDepot): bool {
                return $cashRegister !== null
                    && (int) $cashRegister->depot_id === (int) $managedDepot->id
                    && (float) $cashRegister->total_expected === 150.0;
            });
    }

    public function test_chef_stock_can_close_cash_register_even_with_missing_amount(): void
    {
        $manager = User::factory()->create([
            'role' => 'chef_stock',
            'status' => 'active',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $depot = Depot::query()->create([
            'name' => 'Depot Cloture',
            'code' => 'CLS-1',
            'location' => 'Sousse',
            'status' => 'active',
            'responsible_user_id' => $manager->id,
        ]);

        $depot->drivers()->syncWithoutDetaching([$driver->id]);

        $runsheet = Runsheet::query()->create([
            'status' => 'open',
            'driver_id' => $driver->id,
            'opened_by' => $manager->id,
            'opened_at' => now(),
        ]);

        $delivered = Order::factory()->create([
            'current_depot' => $depot->displayLabel(),
            'order_status' => 'LivrÃ©',
            'payment_method' => 'cash',
            'payment_status' => 'Non payÃ©',
            'total' => 200,
        ]);

        $runsheet->orders()->attach($delivered->id);

        $register = app(DepotCashRegisterService::class)->getOrCreateRegister($depot, $manager);
        $entry = $register->entries()->firstOrFail();
        $entry->update([
            'received_amount' => 140,
            'difference' => -60,
            'status' => 'missing',
            'recorded_by' => $manager->id,
            'recorded_at' => now(),
        ]);
        $register->recalculateTotals();

        $this->actingAs($manager)
            ->post(route('admin.cash.close', $register->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $register->refresh();

        $this->assertSame('closed', $register->status);
        $this->assertSame($manager->id, $register->closed_by);
        $this->assertSame(60.0, (float) $register->total_missing);
    }

    public function test_dashboard_renders_operational_and_status_sections(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Shipper Pilotage',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
        ]);

        $integration = Integration::query()->create([
            'name' => 'Ciblex',
            'short_name' => 'cib',
            'type' => 'CIBLEX',
            'status' => 'active',
            'requires_barcode' => true,
        ]);

        Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'integration_id' => $integration->id,
            'order_status' => 'Livré',
            'payment_status' => 'Payé',
            'total' => 150,
            'integration_barcode' => 'INT-DASH-001',
        ]);

        Runsheet::query()->create([
            'status' => 'open',
            'driver_id' => $driver->id,
            'opened_by' => $admin->id,
            'opened_at' => now(),
        ]);

        ReturnOperation::query()->create([
            'status' => 'open',
            'shipper_name' => $shipper->name,
            'opened_by' => $admin->id,
            'opened_at' => now(),
        ]);

        PaymentOperation::query()->create([
            'status' => 'open',
            'shipper_id' => $shipper->id,
            'shipper_name' => $shipper->name,
            'opened_by' => $admin->id,
            'opened_at' => now(),
        ]);

        IntegrationOperation::query()->create([
            'integration_id' => $integration->id,
            'type' => 'send',
            'status' => 'open',
            'opened_by' => $admin->id,
            'opened_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Performance des 7 derniers jours')
            ->assertSee('Statuts en direct')
            ->assertSee('Livraisons et retours')
            ->assertDontSee('Sante integrations')
            ->assertDontSee('Top expediteurs');
    }

    public function test_integration_pilotage_renders_filters_recent_operations_and_top_shippers(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Shipper Pilotage',
        ]);

        $integration = Integration::query()->create([
            'name' => 'Axess',
            'short_name' => 'axs',
            'type' => 'AXESS',
            'status' => 'active',
            'requires_barcode' => true,
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'integration_id' => $integration->id,
            'order_status' => 'Livré',
            'payment_status' => 'Payé',
            'total' => 210,
            'integration_barcode' => 'INT-PILOT-001',
            'created_at' => now(),
        ]);

        $operation = IntegrationOperation::query()->create([
            'integration_id' => $integration->id,
            'type' => 'payment',
            'status' => 'open',
            'opened_by' => $admin->id,
            'opened_at' => now(),
        ]);

        $operation->orders()->attach($order->id, [
            'stage_status' => 'payment',
            'scanned_by' => $admin->id,
            'scanned_at' => now(),
            'amount' => 210,
        ]);

        $this->actingAs($admin)->get(route('admin.integrations.pilotage', [
            'integration_id' => $integration->id,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
        ]))->assertOk()
            ->assertSee('Filtre actif : Axess')
            ->assertSee('Shipper Pilotage')
            ->assertSee('Voir détail');
    }
}
