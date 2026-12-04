<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class OrderDocumentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_creation_generates_an_external_barcode_automatically(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'phone' => '58119368',
            'address' => 'Kairouan',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.orders.store'), [
            'shipper_id' => $shipper->id,
            'client_name' => 'Hanen',
            'phone' => '23090714',
            'city' => 'Ariana',
            'address' => 'Manzah 6 Ariana',
            'quantity' => 1,
            'total' => 123,
            'package_count' => 1,
            'items_count' => 1,
            'content' => '1',
            'package_type' => 'Petit',
            'notes' => 'Fragile',
        ]);

        $response->assertRedirect(route('admin.orders.index'));

        $order = Order::query()->latest('id')->firstOrFail();

        $this->assertNotNull($order->external_barcode);
        $this->assertSame(str_pad((string) $order->id, 12, '0', STR_PAD_LEFT), $order->external_barcode);
    }

    public function test_selected_orders_are_exported_to_a_real_excel_file(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'phone' => '58119368',
            'address' => 'Kairouan',
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'client_name' => 'Hanen',
            'phone' => '23090714',
            'city' => 'Ariana',
            'address' => 'Manzah 6 Ariana',
            'content' => '1',
            'notes' => 'Permettre d ouvrir',
            'payment_status' => 'Non payé',
            'total' => 123,
            'external_barcode' => '000010069477',
            'integration_barcode' => 'INT-10069477',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.orders.export.excel'), [
            'order_ids' => [$order->id],
        ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $tempFile = tempnam(sys_get_temp_dir(), 'orders-xlsx-');
        file_put_contents($tempFile, $response->streamedContent());

        try {
            $spreadsheet = IOFactory::load($tempFile);
            $sheet = $spreadsheet->getActiveSheet();

            $this->assertSame('Order ID', (string) $sheet->getCell('A1')->getValue());
            $this->assertSame('Barcode', (string) $sheet->getCell('B1')->getValue());
            $this->assertSame((string) $order->id, (string) $sheet->getCell('A2')->getFormattedValue());
            $this->assertSame($order->external_barcode, (string) $sheet->getCell('B2')->getFormattedValue());
            $this->assertSame($order->client_name, (string) $sheet->getCell('C2')->getValue());
        } finally {
            @unlink($tempFile);
        }
    }

    public function test_selected_orders_can_be_rendered_as_delivery_notes(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'phone' => '58119368',
            'address' => 'Kairouan',
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'client_name' => 'Hanen',
            'phone' => '23090714',
            'city' => 'Ariana',
            'address' => 'Manzah 6 Ariana',
            'content' => '1',
            'notes' => 'Permettre d ouvrir',
            'payment_status' => 'Non payé',
            'total' => 123,
            'external_barcode' => '000010069477',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.orders.documents.delivery-notes'), [
            'order_ids' => [$order->id],
        ]);

        $response->assertOk();
        $response->assertSee('BON DE LIVRAISON', false);
        $response->assertSee('000010069477', false);
        $response->assertSee('Hanen', false);
    }

    public function test_orders_index_renders_bulk_actions_toolbar(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
        ]);

        Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'external_barcode' => '000010069478',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.orders.index'));

        $response->assertOk();
        $response->assertSee('Actions groupees commandes');
        $response->assertSee('Imprimer manifeste');
        $response->assertSee('Exporter Excel');
    }
}
