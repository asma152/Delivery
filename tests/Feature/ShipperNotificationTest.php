<?php

namespace Tests\Feature;

use App\Models\AdminNotification;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipperNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_expediteur_sees_only_his_order_notifications(): void
    {
        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
        ]);

        $otherShipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'order_status' => 'Livré',
        ]);

        AdminNotification::query()->create([
            'order_id' => $order->id,
            'audience_user_id' => $shipper->id,
            'audience_role' => 'expediteur',
            'type' => 'delivered',
            'title' => 'Colis livré',
            'message' => 'Le colis TEST-001 a été livré.',
            'barcode' => 'TEST-001',
            'order_status' => 'Livré',
            'color' => 'emerald',
            'icon' => 'ti ti-truck-delivery',
        ]);

        AdminNotification::query()->create([
            'order_id' => $order->id,
            'audience_user_id' => $otherShipper->id,
            'audience_role' => 'expediteur',
            'type' => 'delivered',
            'title' => 'Colis livré',
            'message' => 'Le colis TEST-002 a été livré.',
            'barcode' => 'TEST-002',
            'order_status' => 'Livré',
            'color' => 'emerald',
            'icon' => 'ti ti-truck-delivery',
        ]);

        AdminNotification::query()->create([
            'type' => 'pending',
            'title' => 'Notification admin',
            'message' => 'Notification globale admin.',
            'color' => 'blue',
            'icon' => 'ti ti-bell',
        ]);

        $payload = $this->actingAs($shipper)
            ->getJson(route('shipper.notifications.index'))
            ->assertOk()
            ->json();

        $this->assertSame(1, $payload['unread_count']);
        $this->assertCount(1, $payload['notifications']);
        $this->assertSame('Colis livré', $payload['notifications'][0]['title']);
    }
}
