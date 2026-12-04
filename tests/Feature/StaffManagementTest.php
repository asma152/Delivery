<?php

namespace Tests\Feature;

use App\Models\Depot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_staff_page_and_create_internal_account(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->get(route('admin.staff.index'))
            ->assertOk()
            ->assertSee('Comptes plateforme')
            ->assertSee('Creer un compte')
            ->assertSee('Liste des employes')
            ->assertSee('Administration')
            ->assertSee('RH / Finance');

        $response = $this->actingAs($admin)->post(route('admin.staff.store'), [
            'name' => 'Agent Service',
            'email' => 'agent-service@example.test',
            'phone' => '22114455',
            'role' => 'service_client',
            'status' => 'active',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'access_scopes' => ['dashboard', 'orders', 'returns', 'shippers'],
        ]);

        $response->assertRedirect(route('admin.staff.index'));
        $response->assertSessionHas('success');

        $staff = User::query()->where('email', 'agent-service@example.test')->firstOrFail();

        $this->assertSame('service_client', $staff->role);
        $this->assertSame('active', $staff->status);
        $this->assertSame($admin->id, $staff->created_by);
        $this->assertEqualsCanonicalizing(
            ['dashboard', 'orders', 'returns', 'shippers'],
            $staff->access_scopes ?? []
        );
    }

    public function test_admin_can_create_internal_account_with_cin_and_document(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.staff.store'), [
            'name' => 'Responsable RH',
            'email' => 'rh@example.test',
            'phone' => '22003344',
            'cin' => '12345678',
            'role' => 'rh',
            'status' => 'active',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'access_scopes' => ['dashboard', 'notifications'],
            'cin_document' => UploadedFile::fake()->image('cin.jpg'),
        ]);

        $response->assertRedirect(route('admin.staff.index'));

        $staff = User::query()->where('email', 'rh@example.test')->firstOrFail();

        $this->assertSame('12345678', $staff->cin);
        $this->assertNotNull($staff->cin_document_path);
        Storage::disk('public')->assertExists($staff->cin_document_path);
    }

    public function test_admin_can_create_chef_stock_and_assign_real_depots(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $depotNorth = Depot::query()->create([
            'name' => 'Depot Nord',
            'code' => 'DPN',
            'region' => 'Nabeul',
            'status' => 'active',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_name' => 'Sans responsable',
        ]);

        $depotSouth = Depot::query()->create([
            'name' => 'Depot Sud',
            'code' => 'DPS',
            'region' => 'Sfax',
            'status' => 'active',
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'opening_days' => ['Lun', 'Mar', 'Mer'],
            'responsible_name' => 'Sans responsable',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.staff.store'), [
            'name' => 'Chef Depot Sfax',
            'email' => 'chef-depot@example.test',
            'phone' => '22001122',
            'role' => 'chef_stock',
            'status' => 'active',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'depot_ids' => [$depotNorth->id, $depotSouth->id],
            'access_scopes' => ['dashboard', 'orders', 'depots', 'stock', 'attendance', 'notifications'],
        ]);

        $response->assertRedirect(route('admin.staff.index'));
        $response->assertSessionHas('success');

        $chef = User::query()->where('email', 'chef-depot@example.test')->firstOrFail();

        $this->assertDatabaseHas('depot_user', [
            'depot_id' => $depotNorth->id,
            'user_id' => $chef->id,
        ]);

        $this->assertDatabaseHas('depot_user', [
            'depot_id' => $depotSouth->id,
            'user_id' => $chef->id,
        ]);

        $this->assertDatabaseHas('depots', [
            'id' => $depotNorth->id,
            'responsible_user_id' => $chef->id,
            'responsible_name' => 'Chef Depot Sfax',
        ]);

        $this->assertDatabaseHas('depots', [
            'id' => $depotSouth->id,
            'responsible_user_id' => $chef->id,
            'responsible_email' => 'chef-depot@example.test',
            'responsible_phone' => '22001122',
        ]);
    }

    public function test_admin_can_deactivate_staff_and_revoke_access(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $staff = User::factory()->create([
            'role' => 'service_client',
            'status' => 'active',
            'access_scopes' => ['dashboard', 'orders', 'returns'],
        ]);

        $this->actingAs($admin)->post(route('admin.staff.status', $staff), [
            'status' => 'inactive',
        ])->assertRedirect();

        $staff->refresh();
        $this->assertSame('inactive', $staff->status);

        $this->actingAs($admin)->post(route('admin.staff.revoke-access', $staff))
            ->assertRedirect();

        $staff->refresh();
        $this->assertSame([], $staff->access_scopes ?? []);
        $this->assertSame([], $staff->resolvedAccessScopes());
    }
}
