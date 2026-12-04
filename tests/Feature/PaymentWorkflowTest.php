<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentOperation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_operation_opens_in_pending_mode(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'order_status' => 'Livré',
            'payment_status' => 'Non payé',
            'shipper_delivered_rate' => 10,
            'shipper_tax_rate' => 1,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.payments.store'), [
            'shipper_id' => $shipper->id,
            'order_ids' => [$order->id],
            'notes' => 'Paiement de fin de semaine',
        ]);

        $operation = PaymentOperation::query()->latest('id')->firstOrFail();

        $response->assertRedirect(route('admin.payments.show', $operation));
        $response->assertSessionHas('success', 'Operation paiement creee avec succes.');

        $order->refresh();
        $operation->refresh();

        $this->assertSame('open', $operation->status);
        $this->assertSame('En attente', $order->payment_status);
        $this->assertSame('Paiement de fin de semaine', $operation->notes);
        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'action' => 'payment_opened',
            'actor_id' => $admin->id,
        ]);
    }

    public function test_open_payment_operation_can_be_closed_and_marks_orders_paid(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'order_status' => 'Livré',
            'payment_status' => 'Non payé',
        ]);

        $this->actingAs($admin)->post(route('admin.payments.store'), [
            'shipper_id' => $shipper->id,
            'order_ids' => [$order->id],
        ])->assertSessionHas('success', 'Operation paiement creee avec succes.');

        $operation = PaymentOperation::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.payments.close', $operation))
            ->assertSessionHas('success', 'Operation paiement fermee.');

        $order->refresh();
        $operation->refresh();

        $this->assertSame('closed', $operation->status);
        $this->assertSame('Payé', $order->payment_status);
        $this->assertNotNull($operation->closed_at);
        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'action' => 'payment_confirmed',
            'actor_id' => $admin->id,
        ]);
    }

    public function test_closed_payment_operation_can_be_reopened_and_orders_return_to_pending(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'order_status' => 'Livré',
            'payment_status' => 'Non payé',
        ]);

        $this->actingAs($admin)->post(route('admin.payments.store'), [
            'shipper_id' => $shipper->id,
            'order_ids' => [$order->id],
        ])->assertSessionHas('success', 'Operation paiement creee avec succes.');

        $operation = PaymentOperation::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.payments.close', $operation))
            ->assertSessionHas('success', 'Operation paiement fermee.');

        $this->actingAs($admin)->post(route('admin.payments.reopen', $operation))
            ->assertSessionHas('success', 'Operation paiement rouverte.');

        $order->refresh();
        $operation->refresh();

        $this->assertSame('open', $operation->status);
        $this->assertSame('En attente', $order->payment_status);
        $this->assertNull($operation->closed_at);
        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'action' => 'payment_reopened',
            'actor_id' => $admin->id,
        ]);
    }

    public function test_payment_show_page_loads_with_pending_section(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'order_status' => 'Livré',
            'payment_status' => 'Non payé',
        ]);

        $this->actingAs($admin)->post(route('admin.payments.store'), [
            'shipper_id' => $shipper->id,
            'order_ids' => [$order->id],
        ])->assertSessionHas('success', 'Operation paiement creee avec succes.');

        $operation = PaymentOperation::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.payments.show', $operation))
            ->assertOk()
            ->assertSee('Operation paiement #' . $operation->id)
            ->assertSee('Commandes en attente');
    }
}
