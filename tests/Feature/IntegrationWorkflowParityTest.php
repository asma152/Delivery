<?php

namespace Tests\Feature;

use App\Models\Integration;
use App\Models\IntegrationOperation;
use App\Models\Order;
use App\Models\User;
use App\Services\Integrations\IntegrationCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class IntegrationWorkflowParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_scan_confirms_partner_payment_without_marking_client_payment_as_paid(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $integration = $this->createIntegration();

        $order = Order::factory()->create([
            'integration_id' => $integration->id,
            'order_status' => 'Livré',
            'payment_status' => 'Non payé',
            'integration_status' => 'sent',
            'integration_barcode' => 'INT-PAY-0001',
            'external_barcode' => 'EXT-PAY-0001',
            'tracking_enabled' => true,
        ]);

        $this->actingAs($admin)->post(route('admin.integrations.operations.create', [$integration, 'payment']))
            ->assertSessionHas('success');

        $operation = IntegrationOperation::query()
            ->where('integration_id', $integration->id)
            ->where('type', 'payment')
            ->latest('id')
            ->firstOrFail();

        $this->actingAs($admin)->post(route('admin.integrations.operations.scan.store', [$integration, 'payment', $operation]), [
            'barcode' => 'INT-PAY-0001',
        ])->assertSessionHas('success');

        $order->refresh();
        $operation->refresh();

        $this->assertSame('Non payé', $order->payment_status);
        $this->assertSame('payment_confirmed', $order->integration_status);
        $this->assertNotNull($order->integration_payment_confirmed_at);
        $this->assertSame(1, $operation->paid_count);
        $this->assertDatabaseHas('integration_operation_order', [
            'integration_operation_id' => $operation->id,
            'order_id' => $order->id,
            'stage_status' => 'payment_confirmed',
        ]);
    }

    public function test_removing_scanned_payment_order_restores_previous_order_state(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $integration = $this->createIntegration();

        $sentAt = now()->subDay();

        $order = Order::factory()->create([
            'integration_id' => $integration->id,
            'order_status' => 'Livré',
            'payment_status' => 'Non payé',
            'integration_status' => 'sent',
            'integration_sent_at' => $sentAt,
            'integration_barcode' => 'INT-PAY-0002',
            'external_barcode' => 'EXT-PAY-0002',
            'tracking_enabled' => true,
        ]);

        $this->actingAs($admin)->post(route('admin.integrations.operations.create', [$integration, 'payment']))
            ->assertSessionHas('success');

        $operation = IntegrationOperation::query()
            ->where('integration_id', $integration->id)
            ->where('type', 'payment')
            ->latest('id')
            ->firstOrFail();

        $this->actingAs($admin)->post(route('admin.integrations.operations.scan.store', [$integration, 'payment', $operation]), [
            'barcode' => 'INT-PAY-0002',
        ])->assertSessionHas('success');

        $this->actingAs($admin)->delete(route('admin.integrations.operations.orders.remove', [$integration, 'payment', $operation, $order]))
            ->assertSessionHas('success');

        $order->refresh();
        $operation->refresh();

        $this->assertSame('Non payé', $order->payment_status);
        $this->assertSame('sent', $order->integration_status);
        $this->assertNull($order->integration_payment_confirmed_at);
        $this->assertNotNull($order->integration_sent_at);
        $this->assertSame(0, $operation->orders_count);
        $this->assertDatabaseMissing('integration_operation_order', [
            'integration_operation_id' => $operation->id,
            'order_id' => $order->id,
        ]);
        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'action' => 'integration_payment_removed',
            'actor_id' => $admin->id,
        ]);
    }

    public function test_payment_import_confirms_only_delivered_orders_and_keeps_client_payment_status(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $integration = $this->createIntegration();

        $deliveredOrder = Order::factory()->create([
            'integration_id' => $integration->id,
            'order_status' => 'Livré',
            'payment_status' => 'Non payé',
            'integration_barcode' => 'INT-IMPORT-0001',
            'external_barcode' => 'EXT-IMPORT-0001',
            'tracking_enabled' => true,
        ]);

        $inDeliveryOrder = Order::factory()->create([
            'integration_id' => $integration->id,
            'order_status' => 'En livraison',
            'payment_status' => 'Non payé',
            'integration_barcode' => 'INT-IMPORT-0002',
            'external_barcode' => 'EXT-IMPORT-0002',
            'tracking_enabled' => true,
        ]);

        $file = UploadedFile::fake()->createWithContent(
            'payment-import.csv',
            "INT-IMPORT-0001\nINT-IMPORT-0002\n"
        );

        $this->actingAs($admin)->post(route('admin.integrations.payment.import', $integration), [
            'payment_file' => $file,
        ])->assertSessionHas('success');

        $deliveredOrder->refresh();
        $inDeliveryOrder->refresh();

        $this->assertSame('payment_confirmed', $deliveredOrder->integration_status);
        $this->assertNotNull($deliveredOrder->integration_payment_confirmed_at);
        $this->assertSame('Non payé', $deliveredOrder->payment_status);

        $this->assertNull($inDeliveryOrder->integration_payment_confirmed_at);
        $this->assertNotSame('payment_confirmed', $inDeliveryOrder->integration_status);
    }

    public function test_payment_print_uses_partner_payment_wording(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $integration = $this->createIntegration();

        Order::factory()->create([
            'integration_id' => $integration->id,
            'order_status' => 'Livré',
            'payment_status' => 'Non payé',
            'integration_status' => 'sent',
            'integration_barcode' => 'INT-PRINT-0001',
            'external_barcode' => 'EXT-PRINT-0001',
            'tracking_enabled' => true,
        ]);

        $this->actingAs($admin)->post(route('admin.integrations.operations.create', [$integration, 'payment']))
            ->assertSessionHas('success');

        $operation = IntegrationOperation::query()
            ->where('integration_id', $integration->id)
            ->where('type', 'payment')
            ->latest('id')
            ->firstOrFail();

        $this->actingAs($admin)->post(route('admin.integrations.operations.scan.store', [$integration, 'payment', $operation]), [
            'barcode' => 'INT-PRINT-0001',
        ])->assertSessionHas('success');

        $this->actingAs($admin)->get(route('admin.integrations.operations.print', [$integration, 'payment', $operation]))
            ->assertOk()
            ->assertSee('Paiement partenaire integration', false)
            ->assertSee('Confirmations partenaire', false)
            ->assertSee('Partenaire confirme', false)
            ->assertSee('Client:', false);
    }

    public function test_send_and_receive_workflows_update_real_database_state_and_open_pages(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $integration = $this->createIntegration();

        $sendOrder = Order::factory()->create([
            'integration_id' => $integration->id,
            'order_status' => IntegrationCatalogService::STATUS_IN_DEPOT,
            'payment_status' => IntegrationCatalogService::PAYMENT_UNPAID,
            'integration_barcode' => 'INT-SEND-900101',
            'external_barcode' => 'EXT-SEND-900101',
            'tracking_enabled' => true,
        ]);

        $receiveOrder = Order::factory()->create([
            'integration_id' => $integration->id,
            'order_status' => IntegrationCatalogService::STATUS_INTER_RETURN,
            'payment_status' => IntegrationCatalogService::PAYMENT_UNPAID,
            'integration_status' => 'sent',
            'integration_barcode' => 'INT-RECEIVE-900202',
            'external_barcode' => 'EXT-RECEIVE-900202',
            'tracking_enabled' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.integrations.operations', [$integration, 'send']))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.integrations.operations', [$integration, 'receive']))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.integrations.operations.create', [$integration, 'send']))
            ->assertSessionHas('success');

        $sendOperation = IntegrationOperation::query()
            ->where('integration_id', $integration->id)
            ->where('type', 'send')
            ->latest('id')
            ->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.integrations.operations.scan', [$integration, 'send', $sendOperation]))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.integrations.operations.scan.store', [$integration, 'send', $sendOperation]), [
                'barcode' => 'INT-SEND-900101',
            ])
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->post(route('admin.integrations.operations.calculate', [$integration, 'send', $sendOperation]))
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->get(route('admin.integrations.operations.show', [$integration, 'send', $sendOperation]))
            ->assertOk()
            ->assertSee((string) $sendOrder->id);

        $this->actingAs($admin)
            ->get(route('admin.integrations.operations.print', [$integration, 'send', $sendOperation]))
            ->assertOk()
            ->assertSee('INT-SEND-900101');

        $this->actingAs($admin)
            ->post(route('admin.integrations.operations.close', [$integration, 'send', $sendOperation]))
            ->assertSessionHas('success');

        $sendOrder->refresh();
        $sendOperation->refresh();

        $this->assertSame(IntegrationCatalogService::STATUS_IN_DELIVERY, $sendOrder->order_status);
        $this->assertSame('sent', $sendOrder->integration_status);
        $this->assertNotNull($sendOrder->integration_sent_at);
        $this->assertSame('closed', $sendOperation->status);
        $this->assertSame(1, $sendOperation->orders_count);

        $this->actingAs($admin)
            ->post(route('admin.integrations.operations.create', [$integration, 'receive']))
            ->assertSessionHas('success');

        $receiveOperation = IntegrationOperation::query()
            ->where('integration_id', $integration->id)
            ->where('type', 'receive')
            ->latest('id')
            ->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.integrations.operations.scan', [$integration, 'receive', $receiveOperation]))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.integrations.operations.scan.store', [$integration, 'receive', $receiveOperation]), [
                'barcode' => 'INT-RECEIVE-900202',
            ])
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->post(route('admin.integrations.operations.close', [$integration, 'receive', $receiveOperation]))
            ->assertSessionHas('success');

        $receiveOrder->refresh();
        $receiveOperation->refresh();

        $this->assertSame(IntegrationCatalogService::STATUS_RETURN_RECEIVED, $receiveOrder->order_status);
        $this->assertSame('Recu depot integration', $receiveOrder->sub_status);
        $this->assertSame('received', $receiveOrder->integration_status);
        $this->assertNotNull($receiveOrder->integration_received_at);
        $this->assertSame('closed', $receiveOperation->status);
        $this->assertSame(1, $receiveOperation->orders_count);
    }

    private function createIntegration(): Integration
    {
        return Integration::query()->create([
            'name' => 'Ciblex Test',
            'short_name' => 'cib-test-' . random_int(100, 999),
            'type' => 'CIBLEX',
            'status' => 'active',
            'requires_barcode' => true,
        ]);
    }
}
