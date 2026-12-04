<?php

namespace Tests\Feature;

use App\Models\Integration;
use App\Models\Order;
use App\Models\PaymentOperation;
use App\Models\ReturnOperation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipperDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_shipper_create_and_edit_pages(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Shipper Atlas',
            'email' => 'atlas@example.test',
            'city' => 'Tunis',
        ]);

        $this->actingAs($admin)->get(route('admin.shippers.create'))
            ->assertOk()
            ->assertSee('Ajouter un expediteur')
            ->assertSee('Ville et depot auto');

        $this->actingAs($admin)->get(route('admin.shippers.edit', $shipper))
            ->assertOk()
            ->assertSee('Modifier l expediteur')
            ->assertSee('Numeros et justificatifs');
    }

    public function test_admin_can_open_real_shipper_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Shipper Atlas',
            'email' => 'atlas@example.test',
            'phone' => '21650001122',
            'delivered_rate' => 8,
            'returned_rate' => 4,
            'tax_rate' => 1.5,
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
            'client_name' => 'Meriem Ben Ali',
            'city' => 'Tunis',
            'order_status' => 'Livré',
            'payment_status' => 'Payé',
            'total' => 180,
            'integration_id' => $integration->id,
            'integration_barcode' => 'SHIP-DASH-001',
        ]);

        Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'client_name' => 'Hatem Gharbi',
            'city' => 'Sfax',
            'order_status' => 'En livraison',
            'payment_status' => 'Non payé',
            'total' => 95,
        ]);

        PaymentOperation::query()->create([
            'status' => 'open',
            'shipper_id' => $shipper->id,
            'shipper_name' => $shipper->name,
            'opened_by' => $admin->id,
            'opened_at' => now(),
            'shipper_payment' => 120,
        ]);

        ReturnOperation::query()->create([
            'status' => 'received',
            'shipper_id' => $shipper->id,
            'shipper_name' => $shipper->name,
            'opened_by' => $admin->id,
            'received_by' => $admin->id,
            'opened_at' => now()->subDay(),
            'received_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('admin.shippers.show', $shipper))
            ->assertOk()
            ->assertSee('Dashboard expediteur')
            ->assertSee('Shipper Atlas')
            ->assertSee('Paiements expediteur')
            ->assertSee('Statistiques pick up')
            ->assertSee('Creation de colis')
            ->assertSee('Tunis')
            ->assertSee('Ciblex');
    }
}
