<?php

namespace Tests\Feature;

use App\Models\Depot;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class OrdersWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_import_orders_and_skip_invalid_rows(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Shipper Import',
            'email' => 'shipper-import@example.com',
        ]);

        $depot = Depot::query()->create([
            'name' => 'Depot Import',
            'code' => 'IZO-77',
            'location' => 'Tunis',
            'status' => 'active',
            'is_default' => true,
        ]);

        $sourceOrder = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'client_name' => 'Source Import',
            'phone' => '22000001',
            'city' => 'Tunis',
            'external_barcode' => 'SRC-IMPORT-001',
        ]);

        $csv = implode("\n", [
            'nom;telephone;telephone2;ville;montant_total;contenu;colis;articles;type_de_colis;commande_source_id',
            'Amira;22001122;99112233;Ariana;120,500;Chaussures;2;2;grand;',
            'Bad Line;;99112234;Ariana;55;Sac;1;1;petit;',
            'Yassine;22001123;;Sfax;89.9;T-shirt;1;1;moyen;' . $sourceOrder->id,
        ]);

        $file = UploadedFile::fake()->createWithContent('orders-import.csv', $csv);

        $response = $this->actingAs($admin)->post(route('admin.orders.import'), [
            'file' => $file,
            'default_shipper_id' => $shipper->id,
            'default_depot_id' => $depot->id,
            'form_context' => 'import',
        ]);

        $response->assertRedirect(route('admin.orders.index'));
        $response->assertSessionHas('success', function (string $message) {
            return str_contains($message, '2 commande(s) importee(s) avec succes.')
                && str_contains($message, '1 ligne(s) ignoree(s)');
        });

        $this->assertDatabaseHas('orders', [
            'client_name' => 'Amira',
            'shipper_id' => $shipper->id,
            'current_depot' => $depot->displayLabel(),
            'order_status' => 'En attente',
            'is_exchange' => false,
        ]);

        $importedExchangeOrder = Order::query()
            ->where('client_name', 'Yassine')
            ->latest('id')
            ->firstOrFail();

        $this->assertTrue((bool) $importedExchangeOrder->is_exchange);
        $this->assertSame($sourceOrder->id, $importedExchangeOrder->exchange_source_order_id);
        $this->assertSame('Shipper Import', $importedExchangeOrder->sender);

        $this->assertDatabaseHas('order_histories', [
            'order_id' => $importedExchangeOrder->id,
            'action' => 'imported',
            'actor_id' => $admin->id,
        ]);
    }

    public function test_admin_can_create_exchange_order_linked_to_source_with_history(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Shipper Exchange',
        ]);

        $sourceOrder = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'client_name' => 'Source Client',
            'phone' => '22004455',
            'city' => 'Tunis',
            'external_barcode' => 'SRC-EX-001',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.orders.store'), [
            'shipper_id' => $shipper->id,
            'exchange_source_order_id' => $sourceOrder->id,
            'client_name' => 'Client Exchange',
            'phone' => '22004456',
            'city' => 'Ariana',
            'address' => 'Rue de test',
            'quantity' => 1,
            'total' => 145,
            'package_count' => 1,
            'items_count' => 1,
            'content' => 'Produit echange',
            'package_type' => 'Petit',
            'notes' => 'Verifier avant livraison',
            'form_context' => 'create',
        ]);

        $response->assertRedirect(route('admin.orders.index'));
        $response->assertSessionHas('success', 'Commande creee avec succes.');

        $order = Order::query()
            ->where('client_name', 'Client Exchange')
            ->latest('id')
            ->firstOrFail();

        $this->assertTrue((bool) $order->is_exchange);
        $this->assertSame($sourceOrder->id, $order->exchange_source_order_id);
        $this->assertNotNull($order->external_barcode);

        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'action' => 'exchange_created',
            'actor_id' => $admin->id,
        ]);

        $this->assertDatabaseHas('order_histories', [
            'order_id' => $sourceOrder->id,
            'action' => 'exchange_source_linked',
            'actor_id' => $admin->id,
        ]);
    }

    public function test_exchange_creation_is_rejected_if_source_shipper_differs(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $sourceShipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
        ]);

        $otherShipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
        ]);

        $sourceOrder = Order::factory()->create([
            'shipper_id' => $sourceShipper->id,
            'sender' => $sourceShipper->name,
        ]);

        $response = $this->actingAs($admin)->from(route('admin.orders.index'))->post(route('admin.orders.store'), [
            'shipper_id' => $otherShipper->id,
            'exchange_source_order_id' => $sourceOrder->id,
            'client_name' => 'Mismatch Client',
            'phone' => '22119900',
            'city' => 'Tunis',
            'address' => 'Mismatch street',
            'quantity' => 1,
            'total' => 75,
            'package_count' => 1,
            'items_count' => 1,
            'content' => 'Mismatch',
            'package_type' => 'Petit',
            'form_context' => 'create',
        ]);

        $response->assertRedirect(route('admin.orders.index'));
        $response->assertSessionHas('error', "L'expediteur de la commande d'echange doit etre le meme que celui de la commande source.");

        $this->assertDatabaseMissing('orders', [
            'client_name' => 'Mismatch Client',
        ]);
    }

    public function test_exchange_search_returns_matching_order_payload(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Search Shipper',
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'client_name' => 'Sonia Search',
            'phone' => '22008899',
            'city' => 'Sousse',
            'external_barcode' => 'SEARCH-ORDER-001',
            'content' => 'Recherche produit',
        ]);

        Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'client_name' => 'Autre commande',
            'phone' => '22007788',
            'city' => 'Sousse',
            'external_barcode' => 'SEARCH-ORDER-001-BIS',
            'content' => 'Autre produit',
        ]);

        $response = $this->actingAs($admin)->getJson(route('admin.orders.exchange.search', [
            'query' => 'SEARCH-ORDER-001',
        ]));

        $response->assertOk();
        $response->assertJsonPath('data.0.id', $order->id);
        $response->assertJsonFragment([
            'id' => $order->id,
            'client_name' => 'Sonia Search',
            'shipper_name' => 'Search Shipper',
            'external_barcode' => 'SEARCH-ORDER-001',
        ]);
    }
}
