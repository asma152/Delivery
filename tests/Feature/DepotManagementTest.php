<?php

namespace Tests\Feature;

use App\Models\AdminNotification;
use App\Models\Depot;
use App\Models\DepotAlert;
use App\Models\DepotImage;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DepotManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_depot_pages_and_sidebar_shows_depots_before_stock(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $dashboardResponse = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSeeInOrder(['Commandes', 'Depots', 'Ajouter au stock']);

        $indexResponse = $this->actingAs($admin)->get(route('admin.depots.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Liste des depots');
        $indexResponse->assertSee('Alertes depot');

        $createResponse = $this->actingAs($admin)->get(route('admin.depots.create'));
        $createResponse->assertOk();
        $createResponse->assertSee('Informations generales');
        $createResponse->assertSee('Galerie du depot');
        $createResponse->assertDontSee('Resume du depot');
    }

    public function test_admin_can_create_extended_depot_with_four_images(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $responsible = User::factory()->create([
            'role' => 'chef_stock',
            'status' => 'active',
            'name' => 'Fatih B.',
            'email' => 'fatih@izo.tn',
            'phone' => '58119368',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.depots.store'), [
            'name' => 'Depot Ariana',
            'code' => 'DEP500',
            'region' => 'Ariana',
            'phone' => '71123456',
            'email' => 'ariana@izo.tn',
            'responsible_user_id' => $responsible->id,
            'address' => 'Cite El Wafa, Ariana, Tunis',
            'capacity_sqm' => '2500',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven'],
            'description' => 'Depot principal Ariana.',
            'max_couriers' => '45',
            'max_vehicles' => '28',
            'coverage_km' => '25',
            'depot_type' => 'principal',
            'delivery_zone' => ['Ariana Ville', 'La Soukra'],
            'cover_image_selection' => 'new:2',
            'avg_processing_minutes' => '15',
            'status' => 'active',
            'is_default' => '1',
            'is_sunday_open' => '1',
            'images' => [
                UploadedFile::fake()->image('front.jpg', 1280, 720),
                UploadedFile::fake()->image('inside.jpg', 1280, 720),
                UploadedFile::fake()->image('dock.jpg', 1280, 720),
                UploadedFile::fake()->image('storage.jpg', 1280, 720),
            ],
        ]);

        $depot = Depot::query()->where('code', 'DEP500')->firstOrFail();

        $response->assertRedirect(route('admin.depots.show', $depot));

        $depot->refresh();

        $this->assertSame('Depot Ariana', $depot->name);
        $this->assertSame('Ariana', $depot->region);
        $this->assertSame($responsible->id, $depot->responsible_user_id);
        $this->assertSame('Fatih B.', $depot->responsible_name);
        $this->assertSame('58119368', $depot->responsible_phone);
        $this->assertSame('fatih@izo.tn', $depot->responsible_email);
        $this->assertSame('Ariana Ville | La Soukra', $depot->delivery_zone);
        $this->assertSame($admin->id, $depot->created_by);
        $this->assertTrue((bool) $depot->is_default);
        $this->assertTrue((bool) $depot->is_sunday_open);
        $this->assertCount(4, DepotImage::query()->where('depot_id', $depot->id)->get());
        $this->assertDatabaseHas('depot_images', [
            'depot_id' => $depot->id,
            'sort_order' => 3,
            'is_cover' => true,
        ]);
        $this->assertDatabaseHas('depot_user', [
            'depot_id' => $depot->id,
            'user_id' => $responsible->id,
        ]);

        $storedImage = DepotImage::query()->where('depot_id', $depot->id)->firstOrFail();
        Storage::disk('public')->assertExists($storedImage->path);
    }

    public function test_depot_rejects_more_than_four_images(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $depot = Depot::query()->create([
            'name' => 'Depot Test',
            'code' => 'DEP009',
            'region' => 'Sousse',
            'address' => 'Route ceinture',
            'responsible_name' => 'Responsable test',
            'status' => 'active',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
        ]);

        foreach (range(1, 4) as $index) {
            $path = "depots/existing-{$index}.jpg";
            Storage::disk('public')->put($path, 'fake-image');

            DepotImage::query()->create([
                'depot_id' => $depot->id,
                'path' => $path,
                'original_name' => "existing-{$index}.jpg",
                'is_cover' => $index === 1,
                'sort_order' => $index,
            ]);
        }

        $response = $this->actingAs($admin)->from(route('admin.depots.edit', $depot))->put(route('admin.depots.update', $depot), [
            'name' => $depot->name,
            'code' => $depot->code,
            'region' => $depot->region,
            'address' => $depot->address,
            'responsible_name' => $depot->responsible_name,
            'status' => $depot->status,
            'opening_time' => $depot->opening_time,
            'closing_time' => $depot->closing_time,
            'opening_days' => $depot->opening_days,
            'images' => [
                UploadedFile::fake()->image('new.jpg'),
            ],
        ]);

        $response->assertRedirect(route('admin.depots.edit', $depot));
        $response->assertSessionHasErrors('images');
        $this->assertCount(4, DepotImage::query()->where('depot_id', $depot->id)->get());
    }

    public function test_depot_image_route_serves_legacy_storage_prefixed_paths(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $depot = Depot::query()->create([
            'name' => 'Depot Legacy',
            'code' => 'DEP777',
            'region' => 'Tunis',
            'address' => 'Centre ville',
            'responsible_name' => 'Legacy Manager',
            'status' => 'active',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
        ]);

        Storage::disk('public')->put('depots/legacy-photo.jpg', 'legacy-photo-binary');

        $image = DepotImage::query()->create([
            'depot_id' => $depot->id,
            'path' => 'storage/depots/legacy-photo.jpg',
            'original_name' => 'legacy-photo.jpg',
            'is_cover' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.depots.images.show', $image))
            ->assertOk();
    }

    public function test_admin_can_choose_existing_primary_depot_photo_on_update(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $depot = Depot::query()->create([
            'name' => 'Depot Photos',
            'code' => 'DEP778',
            'region' => 'Sousse',
            'address' => 'Route ceinture',
            'responsible_name' => 'Photo Manager',
            'status' => 'active',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
        ]);

        Storage::disk('public')->put('depots/photo-1.jpg', 'one');
        Storage::disk('public')->put('depots/photo-2.jpg', 'two');

        $firstImage = DepotImage::query()->create([
            'depot_id' => $depot->id,
            'path' => 'depots/photo-1.jpg',
            'original_name' => 'photo-1.jpg',
            'is_cover' => true,
            'sort_order' => 1,
        ]);

        $secondImage = DepotImage::query()->create([
            'depot_id' => $depot->id,
            'path' => 'depots/photo-2.jpg',
            'original_name' => 'photo-2.jpg',
            'is_cover' => false,
            'sort_order' => 2,
        ]);

        $this->actingAs($admin)->put(route('admin.depots.update', $depot), [
            'name' => $depot->name,
            'code' => $depot->code,
            'region' => $depot->region,
            'address' => $depot->address,
            'responsible_name' => $depot->responsible_name,
            'status' => $depot->status,
            'opening_time' => $depot->opening_time,
            'closing_time' => $depot->closing_time,
            'opening_days' => $depot->opening_days,
            'cover_image_selection' => 'existing:' . $secondImage->id,
        ])->assertRedirect(route('admin.depots.show', $depot));

        $firstImage->refresh();
        $secondImage->refresh();

        $this->assertFalse((bool) $firstImage->is_cover);
        $this->assertTrue((bool) $secondImage->is_cover);
    }

    public function test_admin_can_send_read_and_resolve_depot_alerts(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $receiver = User::factory()->create([
            'role' => 'chef_stock',
            'status' => 'active',
            'name' => 'Yassine M.',
        ]);

        $depot = Depot::query()->create([
            'name' => 'Depot Monastir',
            'code' => 'DEP005',
            'region' => 'Monastir',
            'address' => 'Route de Kairouan',
            'status' => 'active',
            'responsible_user_id' => $receiver->id,
            'responsible_name' => 'Yassine M.',
            'responsible_phone' => '22110099',
            'responsible_email' => 'yassine@izo.tn',
            'capacity_sqm' => 1450,
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
        ]);

        $response = $this->actingAs($admin)->post(route('admin.depots.alerts.store'), [
            'depot_id' => $depot->id,
            'priority' => 'high',
            'title' => 'Saturation quai 2',
            'message' => 'Le quai 2 est sature et demande un renfort immediat.',
        ]);

        $response->assertRedirect();

        $alert = DepotAlert::query()->firstOrFail();
        $this->assertSame($depot->id, $alert->depot_id);
        $this->assertSame($receiver->id, $alert->receiver_id);
        $this->assertSame('active', $alert->status);

        $this->assertDatabaseHas('admin_notifications', [
            'type' => 'depot_alert',
            'actor_id' => $admin->id,
            'audience_user_id' => $receiver->id,
            'audience_role' => 'chef_stock',
        ]);

        $this->actingAs($receiver)
            ->getJson(route('admin.notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.type', 'depot_alert')
            ->assertJsonPath('notifications.0.order_url', route('admin.depot-attendance.today', ['depot_id' => $depot->id]));

        $this->actingAs($receiver)
            ->get(route('admin.depot-attendance.today', ['depot_id' => $depot->id]))
            ->assertOk()
            ->assertSee(route('admin.notifications.index'), false);

        $this->actingAs($admin)
            ->post(route('admin.depots.alerts.read', $alert))
            ->assertRedirect();

        $alert->refresh();
        $this->assertSame('read', $alert->status);
        $this->assertNotNull($alert->read_at);

        $this->actingAs($admin)
            ->post(route('admin.depots.alerts.resolve', $alert))
            ->assertRedirect();

        $alert->refresh();
        $this->assertSame('resolved', $alert->status);
        $this->assertNotNull($alert->resolved_at);
        $this->assertSame($admin->id, $alert->resolved_by);
        $this->assertSame(1, AdminNotification::query()->where('type', 'depot_alert')->count());
    }

    public function test_chef_stock_alert_is_sent_directly_to_admin(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'name' => 'Admin Central',
        ]);

        $chef = User::factory()->create([
            'role' => 'chef_stock',
            'status' => 'active',
            'name' => 'Responsable Sousse',
        ]);

        $depot = Depot::query()->create([
            'name' => 'Depot Sousse',
            'code' => 'DEP006',
            'region' => 'Sousse',
            'address' => 'Avenue Habib Bourguiba',
            'status' => 'active',
            'responsible_user_id' => $chef->id,
            'responsible_name' => $chef->name,
            'responsible_phone' => '22114400',
            'responsible_email' => 'chef-sousse@izo.tn',
            'capacity_sqm' => 1100,
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
        ]);

        $this->actingAs($chef)->post(route('admin.depots.alerts.store'), [
            'depot_id' => $depot->id,
            'priority' => 'critical',
            'title' => 'Incident quai',
            'message' => 'Le quai principal est bloque et demande une action immediate.',
        ])->assertRedirect();

        $alert = DepotAlert::query()->latest('id')->firstOrFail();

        $this->assertSame($chef->id, $alert->sender_id);
        $this->assertSame($admin->id, $alert->receiver_id);

        $this->assertDatabaseHas('admin_notifications', [
            'type' => 'depot_alert',
            'actor_id' => $chef->id,
            'audience_user_id' => $admin->id,
            'audience_role' => 'admin',
        ]);
    }

    public function test_depot_responsible_account_must_be_stock_or_chef_stock(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $invalidResponsible = User::factory()->create([
            'role' => 'service_client',
            'status' => 'active',
            'name' => 'Service Client Test',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.depots.create'))
            ->post(route('admin.depots.store'), [
                'name' => 'Depot Validation',
                'code' => 'DEPVAL',
                'region' => 'Tunis',
                'responsible_user_id' => $invalidResponsible->id,
                'responsible_name' => 'Service Client Test',
                'status' => 'active',
                'opening_time' => '08:00',
                'closing_time' => '18:00',
                'opening_days' => ['Lun', 'Mar', 'Mer'],
            ])
            ->assertRedirect(route('admin.depots.create'))
            ->assertSessionHasErrors('responsible_user_id');
    }

    public function test_admin_can_update_depot_and_current_order_labels_follow_new_code_and_name(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $depot = Depot::query()->create([
            'name' => 'Depot Sud',
            'code' => 'DEP200',
            'region' => 'Sfax',
            'address' => 'Zone Industrielle Sfax',
            'status' => 'active',
            'responsible_name' => 'Nour H.',
            'responsible_phone' => '22113344',
            'responsible_email' => 'nour@izo.tn',
            'capacity_sqm' => 1500,
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
        ]);

        $imagePath = 'depots/existing.jpg';
        Storage::disk('public')->put($imagePath, 'fake-image');

        $image = DepotImage::query()->create([
            'depot_id' => $depot->id,
            'path' => $imagePath,
            'original_name' => 'existing.jpg',
            'is_cover' => true,
            'sort_order' => 1,
        ]);

        $order = Order::factory()->create([
            'current_depot' => $depot->displayLabel(),
            'order_status' => 'Au dÃ©pÃ´t',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.depots.update', $depot), [
            'name' => 'Depot Nord',
            'code' => 'DEP910',
            'region' => 'Bizerte',
            'responsible_name' => 'Nour H.',
            'responsible_phone' => '22113344',
            'responsible_email' => 'nour@izo.tn',
            'address' => 'Zone Portuaire Bizerte',
            'capacity_sqm' => '1800',
            'opening_time' => '07:30',
            'closing_time' => '19:00',
            'opening_days' => ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'],
            'max_couriers' => '32',
            'max_vehicles' => '18',
            'coverage_km' => '30',
            'depot_type' => 'regional',
            'delivery_zone' => ['Bizerte', 'Menzel Bourguiba'],
            'avg_processing_minutes' => '20',
            'status' => 'active',
            'remove_image_ids' => [$image->id],
        ]);

        $response->assertRedirect(route('admin.depots.show', $depot));

        $depot->refresh();
        $order->refresh();

        $this->assertSame('Depot Nord', $depot->name);
        $this->assertSame('DEP910', $depot->code);
        $this->assertSame('Bizerte | Menzel Bourguiba', $depot->delivery_zone);
        $this->assertSame('DEP910 - Depot Nord', $order->current_depot);
        $this->assertDatabaseMissing('depot_images', [
            'id' => $image->id,
        ]);
        Storage::disk('public')->assertMissing($imagePath);
    }
}


