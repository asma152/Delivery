<?php

namespace Tests\Feature;

use App\Models\AdminNotification;
use App\Models\Order;
use App\Models\PaymentOperation;
use App\Models\ReturnOperation;
use App\Models\Runsheet;
use App\Models\User;
use App\Services\Orders\OrderWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ShipperPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_expediteur_can_open_his_portal_sections(): void
    {
        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Expediteur Wassili Route',
        ]);

        Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'order_status' => 'En attente',
            'payment_status' => 'Non payé',
        ]);

        PaymentOperation::query()->create([
            'status' => 'open',
            'shipper_id' => $shipper->id,
            'shipper_name' => $shipper->name,
            'opened_by' => $shipper->id,
            'opened_at' => now(),
            'shipper_payment' => 120,
            'total_amount' => 200,
        ]);

        ReturnOperation::query()->create([
            'status' => 'open',
            'shipper_id' => $shipper->id,
            'shipper_name' => $shipper->name,
            'opened_by' => $shipper->id,
            'opened_at' => now(),
        ]);

        $this->actingAs($shipper)->get(route('shipper.dashboard'))
            ->assertOk()
            ->assertSee('Performance des 7 derniers jours')
            ->assertSee('Tableau par gouvernorat')
            ->assertSee('Livraisons et retours');

        $this->actingAs($shipper)->get(route('shipper.orders.index'))
            ->assertOk()
            ->assertSee('Creer un pick up')
            ->assertSee('Mes pick up');

        $this->actingAs($shipper)->get(route('shipper.payments.index'))
            ->assertOk()
            ->assertSee('Lots paiement')
            ->assertSee('Repartition par statut de paiement')
            ->assertDontSee('Commandes a suivre');

        $this->actingAs($shipper)->get(route('shipper.returns.index'))
            ->assertOk()
            ->assertSee('Retour expediteur')
            ->assertSee('Répartition retours')
            ->assertSee('Lots retour');
    }

    public function test_expediteur_can_create_order_that_starts_pending(): void
    {
        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Expediteur Wassili Route',
        ]);

        $response = $this->actingAs($shipper)->post(route('shipper.orders.store'), [
            'client_name' => 'Sarra Ben Salem',
            'phone' => '22111222',
            'city' => 'Tunis',
            'address' => 'Centre ville',
            'quantity' => 2,
            'total' => 135,
            'package_count' => 1,
            'items_count' => 2,
            'content' => 'Produits cosmetiques',
            'package_type' => 'Petit',
            'notes' => 'Appeler avant livraison',
        ]);

        $response->assertRedirect(route('shipper.orders.index'));

        $this->assertDatabaseHas('orders', [
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'client_name' => 'Sarra Ben Salem',
            'order_status' => 'En attente',
        ]);
    }

    public function test_expediteur_sees_status_updates_done_by_admin(): void
    {
        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Expediteur Wassili Route',
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'client_name' => 'Nour Bouslama',
            'order_status' => 'En attente',
            'payment_status' => 'Non payé',
        ]);

        $workflow = app(OrderWorkflowService::class);

        $this->actingAs($admin);
        $workflow->updateStatus($order, [
            'order_status' => 'Au dépôt',
        ]);

        $this->actingAs($shipper)->get(route('shipper.orders.index', ['open_order' => $order->id]))
            ->assertOk()
            ->assertSee('Au dépôt');

        $this->actingAs($admin);
        $workflow->updateStatus($order->fresh(), [
            'order_status' => 'En livraison',
        ]);

        $this->actingAs($shipper)->get(route('shipper.dashboard'))
            ->assertOk()
            ->assertSee('En livraison');

        $this->actingAs($admin);
        $workflow->updateStatus($order->fresh(), [
            'order_status' => 'À vérifier',
        ]);

        $this->actingAs($shipper)->get(route('shipper.returns.index'))
            ->assertOk()
            ->assertSee('À vérifier');
    }

    public function test_expediteur_can_only_update_price_and_admin_is_notified(): void
    {
        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Expediteur Wassili Route',
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'client_name' => 'Client Test',
            'order_status' => 'En attente',
            'payment_status' => 'Non payé',
            'total' => 120,
        ]);

        $response = $this->actingAs($shipper)->put(route('shipper.orders.update', $order), [
            'total' => 145,
        ]);

        $response->assertRedirect(route('shipper.orders.index', ['open_order' => $order->id]));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'total' => 145,
            'client_name' => 'Client Test',
        ]);

        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'action' => 'shipper_price_updated',
        ]);

        $this->assertDatabaseHas('admin_notifications', [
            'order_id' => $order->id,
            'type' => 'shipper_price_updated',
        ]);
    }

    public function test_expediteur_can_update_price_even_when_order_is_in_delivery(): void
    {
        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Expediteur Wassili Route',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
            'name' => 'Livreur Test',
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'client_name' => 'Client En Livraison',
            'order_status' => 'En livraison',
            'payment_status' => 'Non payé',
            'total' => 90,
        ]);

        $response = $this->actingAs($shipper)->put(route('shipper.orders.update', $order), [
            'total' => 110,
        ]);

        $response->assertRedirect(route('shipper.orders.index', ['open_order' => $order->id]));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'total' => 110,
            'order_status' => 'En livraison',
        ]);

        $this->assertDatabaseHas('admin_notifications', [
            'order_id' => $order->id,
            'type' => 'shipper_price_updated',
        ]);
    }

    public function test_admin_and_driver_receive_notifications_for_price_and_status_changes(): void
    {
        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Expediteur Wassili Route',
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'name' => 'Admin Wassili Route',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
            'name' => 'Livreur Test',
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'order_status' => 'En livraison',
            'payment_status' => 'Non payé',
            'total' => 80,
        ]);

        $runsheet = Runsheet::query()->create([
            'status' => 'open',
            'driver_id' => $driver->id,
            'opened_by' => $admin->id,
            'opened_at' => now(),
        ]);

        $runsheet->orders()->attach($order->id);

        $this->actingAs($shipper)->put(route('shipper.orders.update', $order), [
            'total' => 95,
        ])->assertRedirect(route('shipper.orders.index', ['open_order' => $order->id]));

        $this->assertDatabaseHas('admin_notifications', [
            'order_id' => $order->id,
            'type' => 'shipper_price_updated',
            'audience_role' => 'admin',
        ]);

        $this->assertDatabaseHas('admin_notifications', [
            'order_id' => $order->id,
            'type' => 'shipper_price_updated',
            'audience_user_id' => $driver->id,
        ]);

        $workflow = app(OrderWorkflowService::class);

        $this->actingAs($admin);
        $workflow->updateStatus($order->fresh(), [
            'order_status' => 'Livré',
        ]);

        $this->assertDatabaseHas('admin_notifications', [
            'order_id' => $order->id,
            'type' => 'delivered',
            'audience_role' => 'admin',
        ]);

        $this->assertDatabaseHas('admin_notifications', [
            'order_id' => $order->id,
            'type' => 'delivered',
            'audience_user_id' => $driver->id,
        ]);

        $driverPayload = $this->actingAs($driver)
            ->getJson(route('driver.notifications.index'))
            ->assertOk()
            ->json();

        $this->assertSame(
            2,
            AdminNotification::query()->where('order_id', $order->id)->where('audience_user_id', $driver->id)->count()
        );
        $this->assertNotEmpty($driverPayload['notifications']);
    }

    public function test_expediteur_accepts_payment_lot_and_it_closes(): void
    {
        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Expediteur Wassili Route',
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'client_name' => 'Client Paiement',
            'order_status' => 'Livré',
            'payment_status' => 'En attente',
            'total' => 200,
        ]);

        $operation = PaymentOperation::query()->create([
            'status' => 'open',
            'shipper_id' => $shipper->id,
            'shipper_name' => $shipper->name,
            'opened_by' => $shipper->id,
            'opened_at' => now(),
            'orders_count' => 1,
            'total_amount' => 200,
            'delivery_fees' => 10,
            'return_fees' => 0,
            'source_withholding' => 6,
            'shipper_payment' => 184,
        ]);

        $operation->orders()->attach($order->id, [
            'amount' => 200,
            'delivery_fee' => 10,
            'return_fee' => 0,
            'source_withholding' => 6,
            'net_amount' => 184,
        ]);

        $this->actingAs($shipper)
            ->post(route('shipper.payments.accept', $operation))
            ->assertSessionHas('success', 'Lot paiement accepte et cloture avec succes.');

        $this->assertDatabaseHas('payment_operations', [
            'id' => $operation->id,
            'status' => 'closed',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'Payé',
        ]);
    }

    public function test_expediteur_can_print_and_export_only_his_payment_operations(): void
    {
        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Expediteur Wassili Route',
        ]);

        $otherShipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Autre expediteur',
        ]);

        $order = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'client_name' => 'Client Paiement',
            'order_status' => 'Livre',
            'payment_status' => 'En attente',
            'total' => 180,
        ]);

        $operation = PaymentOperation::query()->create([
            'status' => 'open',
            'shipper_id' => $shipper->id,
            'shipper_name' => $shipper->name,
            'opened_by' => $shipper->id,
            'opened_at' => now(),
            'orders_count' => 1,
            'total_amount' => 180,
            'delivery_fees' => 12,
            'return_fees' => 0,
            'source_withholding' => 9,
            'shipper_payment' => 159,
        ]);

        $operation->orders()->attach($order->id, [
            'amount' => 180,
            'delivery_fee' => 12,
            'return_fee' => 0,
            'source_withholding' => 9,
            'net_amount' => 159,
        ]);

        $this->actingAs($shipper)
            ->get(route('shipper.payments.print', $operation))
            ->assertOk()
            ->assertSee('Reglement expediteur')
            ->assertSee($shipper->name);

        $this->actingAs($shipper)
            ->post(route('shipper.payments.export', $operation))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($otherShipper)
            ->get(route('shipper.payments.print', $operation))
            ->assertNotFound();
    }

    public function test_expediteur_can_print_only_his_selected_manifest_and_labels(): void
    {
        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Expediteur Wassili Route',
        ]);

        $otherShipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Autre expediteur',
        ]);

        $ownOrder = Order::factory()->create([
            'shipper_id' => $shipper->id,
            'sender' => $shipper->name,
            'client_name' => 'Client Impression',
            'external_barcode' => 'SHIPPER-0001',
            'content' => 'Colis test',
        ]);

        $otherOrder = Order::factory()->create([
            'shipper_id' => $otherShipper->id,
            'sender' => $otherShipper->name,
            'client_name' => 'Client Bloque',
            'external_barcode' => 'OTHER-0002',
            'content' => 'Colis prive',
        ]);

        $this->actingAs($shipper)
            ->post(route('shipper.orders.documents.manifest'), [
                'order_ids' => [$ownOrder->id],
            ])
            ->assertOk()
            ->assertSee('MANIFESTE', false)
            ->assertSee('SHIPPER-0001', false);

        $this->actingAs($shipper)
            ->post(route('shipper.orders.documents.delivery-notes'), [
                'order_ids' => [$ownOrder->id],
            ])
            ->assertOk()
            ->assertSee('BON DE LIVRAISON', false)
            ->assertSee('Ouverture colis', false);

        $this->actingAs($shipper)
            ->post(route('shipper.orders.documents.manifest'), [
                'order_ids' => [$otherOrder->id],
            ])
            ->assertNotFound();
    }

    public function test_expediteur_can_download_exact_import_template(): void
    {
        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
        ]);

        $response = $this->actingAs($shipper)
            ->get(route('shipper.orders.import.template'));

        $response
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();

        $this->assertStringContainsString('nom_client;telephone;telephone_2;ville;localite;adresse;type_de_colis;quantite;nombre_de_colis;nombre_d_articles;montant_total;designation_produit;reference_interne;instructions;note_privee;autoriser_ouverture;fragile;echange', $content);
        $this->assertStringContainsString('"Sarra Ben Salem";22111222;99112233;Tunis;"El Menzah";"10 rue de Marseille, 3eme etage";Petit;1;1;1;135.000;"Produits cosmetiques";REF-EXP-001;"Appeler 15 min avant";"Client prefere apres 16h";oui;non;non', $content);
    }

    public function test_expediteur_can_import_orders_from_csv_into_his_account(): void
    {
        $shipper = User::factory()->create([
            'role' => 'expediteur',
            'status' => 'active',
            'name' => 'Expediteur Wassili Route',
        ]);

        $csv = implode("\n", [
            'nom_client;telephone;telephone_2;ville;localite;adresse;type_de_colis;quantite;nombre_de_colis;nombre_d_articles;montant_total;designation_produit;reference_interne;instructions;note_privee;autoriser_ouverture;fragile;echange',
            'Meriem Trabelsi;22001122;99112233;Tunis;El Menzah;8 rue de Rome;Moyen;2;2;2;180.500;Packs beaute;REF-CSV-001;Appeler avant livraison;Client VIP;oui;oui;non',
        ]);

        $file = UploadedFile::fake()->createWithContent('shipper-orders.csv', $csv);

        $response = $this->actingAs($shipper)->post(route('shipper.orders.import'), [
            'file' => $file,
            'form_context' => 'import',
        ]);

        $response->assertRedirect(route('shipper.orders.index'));
        $response->assertSessionHas('success', function (string $message): bool {
            return str_contains($message, '1 commande(s) importee(s) avec succes.');
        });

        $order = Order::query()
            ->where('shipper_id', $shipper->id)
            ->where('client_name', 'Meriem Trabelsi')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('Expediteur Wassili Route', $order->sender);
        $this->assertSame('Tunis', $order->city);
        $this->assertSame('El Menzah', $order->locality);
        $this->assertSame('REF-CSV-001', $order->internal_reference);
        $this->assertSame('Appeler avant livraison', $order->notes);
        $this->assertTrue((bool) $order->allow_open);
        $this->assertTrue((bool) $order->fragile);
        $this->assertStringContainsString('Client VIP', (string) $order->private_note);
        $this->assertStringContainsString('secondaire', (string) $order->private_note);
        $this->assertStringContainsString('99112233', (string) $order->private_note);

        $this->assertDatabaseHas('order_histories', [
            'order_id' => $order->id,
            'action' => 'imported',
        ]);
    }
}
