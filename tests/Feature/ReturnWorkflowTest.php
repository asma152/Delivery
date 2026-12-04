<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\ReturnOperation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturnWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_return_operation_show_page_loads_and_lifecycle_updates_statuses(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'order_status' => 'Retour',
            'payment_status' => 'Non payé',
        ]);

        $this->actingAs($admin)->post(route('admin.returns.store'), [
            'shipper_id' => $shipper->id,
            'order_ids' => [$order->id],
            'notes' => 'Retour terrain',
        ])->assertSessionHas('success', 'Operation retour ouverte avec succes.');

        $operation = ReturnOperation::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.returns.show', $operation))
            ->assertOk()
            ->assertSee('Operation retour #' . $operation->id)
            ->assertSee('Commandes en attente');

        $order->refresh();
        $this->assertSame('Retour dépôt', $order->order_status);

        $this->actingAs($admin)->post(route('admin.returns.close', $operation))
            ->assertSessionHas('success', 'Operation retour fermee avec succes.');

        $order->refresh();
        $operation->refresh();
        $this->assertSame('closed', $operation->status);
        $this->assertSame('Retour final', $order->order_status);

        $this->actingAs($admin)->post(route('admin.returns.receive', $operation))
            ->assertSessionHas('success', 'Operation retour marquee comme recue.');

        $order->refresh();
        $operation->refresh();
        $this->assertSame('received', $operation->status);
        $this->assertSame('Retour reçu', $order->order_status);
    }
}
