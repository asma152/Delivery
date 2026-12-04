<?php

namespace Tests\Feature;

use App\Models\Depot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DriverProfilesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_driver_create_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.drivers.create'));

        $response->assertOk();
        $response->assertSee('Informations personnelles');
        $response->assertSee('Statut du compte');
        $response->assertSee('Informations bancaires');
        $response->assertSee('Informations familiales');
    }

    public function test_admin_can_create_driver_with_only_required_fields(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.drivers.store'), [
            'name' => 'Driver Minimal',
            'email' => 'driver-minimal@example.com',
            'role' => 'livreur',
            'driver_type' => 'independant',
            'status' => 'active',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);

        $driver = User::query()->where('email', 'driver-minimal@example.com')->firstOrFail();

        $response->assertRedirect(route('admin.drivers.show', $driver));
        $this->assertSame('Driver Minimal', $driver->name);
        $this->assertSame('livreur', $driver->role);
        $this->assertSame('independant', $driver->driver_type);
        $this->assertSame('active', $driver->status);
        $this->assertNull($driver->phone);
        $this->assertNull($driver->address);
        $this->assertNull($driver->vehicle_registration);
    }

    public function test_admin_can_create_driver_with_extended_profile_and_documents(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $depot = Depot::query()->where('code', 'IZO-1')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('admin.drivers.store'), [
            'name' => 'Kamel Kamel',
            'email' => 'kamel.driver@example.com',
            'phone' => '077777777',
            'secondary_phone' => '055555555',
            'address' => 'Cite El Wafa, Ariana, Tunis',
            'cin' => '12345678',
            'gender' => 'homme',
            'date_of_birth' => '1995-08-15',
            'nationality' => 'Tunisienne',
            'social_security_number' => '987654321',
            'family_status' => 'marie',
            'children_count' => '2',
            'is_head_of_family' => '1',
            'emergency_contact_name' => 'Ahmed Kamel',
            'emergency_contact_phone' => '099999999',
            'emergency_contact_relationship' => 'Frere',
            'bank_name' => 'STB',
            'rib_number' => '11123456789011123456',
            'bank_account_number' => '10111234567890111234',
            'net_salary' => '1450.00',
            'role' => 'livreur',
            'driver_type' => 'independant',
            'is_flat_rate' => '1',
            'is_young_entrepreneur' => '1',
            'vehicle_name' => 'Renault Kangoo',
            'vehicle_registration' => '123 TU 4567',
            'delivered_rate' => '14.50',
            'average_rating' => '4.8',
            'notes' => 'Livreur principal Ariana.',
            'depot_ids' => [$depot->id],
            'status' => 'active',
            'profile_photo' => UploadedFile::fake()->image('profile.jpg'),
            'cin_front_file' => UploadedFile::fake()->image('cin-front.jpg'),
            'rib_document_file' => UploadedFile::fake()->create('rib.pdf', 50, 'application/pdf'),
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);

        $driver = User::query()->where('email', 'kamel.driver@example.com')->firstOrFail();

        $response->assertRedirect(route('admin.drivers.show', $driver));

        $driver->refresh();

        $this->assertSame('Kamel Kamel', $driver->name);
        $this->assertSame('independant', $driver->driver_type);
        $this->assertTrue((bool) $driver->is_flat_rate);
        $this->assertTrue((bool) $driver->is_young_entrepreneur);
        $this->assertSame('10111234567890111234', $driver->bank_account_number);
        $this->assertSame($admin->id, $driver->created_by);
        $this->assertNotNull($driver->activated_at);
        $this->assertNotNull($driver->profile_photo_path);
        Storage::disk('public')->assertExists($driver->profile_photo_path);

        $this->assertEquals([$depot->id], $driver->depots()->pluck('depots.id')->all());
        $this->assertDatabaseHas('driver_documents', [
            'driver_id' => $driver->id,
            'type' => 'cin_front',
            'status' => 'validated',
        ]);
        $this->assertDatabaseHas('driver_documents', [
            'driver_id' => $driver->id,
            'type' => 'rib_document',
            'status' => 'validated',
        ]);
        $this->assertDatabaseHas('driver_activity_logs', [
            'driver_id' => $driver->id,
            'type' => 'profile_created',
        ]);
    }

    public function test_driver_detail_page_renders_new_layout(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
            'driver_type' => 'independant',
            'vehicle_registration' => '111 TU 2222',
            'vehicle_name' => 'Yamaha Nmax',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.drivers.show', $driver));

        $response->assertOk();
        $response->assertSee('Detail du livreur');
        $response->assertSee('Performance rapide');
        $response->assertSee('Statut des documents');
        $response->assertSee('Informations bancaires');
        $response->assertSee('Yamaha Nmax');
    }

    public function test_admin_can_update_driver_from_detail_page(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $depot = Depot::query()->where('code', 'IZO-1')->firstOrFail();

        $driver = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
            'driver_type' => 'independant',
            'vehicle_registration' => '333 TU 4444',
            'created_by' => $admin->id,
            'activated_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($admin)->put(route('admin.drivers.update', $driver), [
            'name' => 'Driver Updated',
            'email' => $driver->email,
            'phone' => '20000000',
            'secondary_phone' => '30000000',
            'address' => 'Ariana centre',
            'cin' => 'CIN-999',
            'gender' => 'femme',
            'date_of_birth' => '1996-05-05',
            'nationality' => 'Tunisienne',
            'social_security_number' => 'SSN-NEW-1',
            'family_status' => 'marie',
            'children_count' => '1',
            'emergency_contact_name' => 'Sonia Updated',
            'emergency_contact_phone' => '40000000',
            'emergency_contact_relationship' => 'Soeur',
            'bank_name' => 'BIAT',
            'rib_number' => 'RIB-NEW-1',
            'bank_account_number' => '12345678901234567890',
            'net_salary' => '1650.50',
            'role' => 'livreur_prive',
            'driver_type' => 'prive',
            'is_flat_rate' => '1',
            'vehicle_name' => 'Piaggio Liberty',
            'vehicle_registration' => '333 TU 4444',
            'delivered_rate' => '18.50',
            'average_rating' => '4.6',
            'notes' => 'Profil mis a jour.',
            'depot_ids' => [$depot->id],
            'status' => 'inactive',
            'contract_file' => UploadedFile::fake()->create('contract.pdf', 50, 'application/pdf'),
        ]);

        $response->assertRedirect(route('admin.drivers.show', $driver));

        $driver->refresh();

        $this->assertSame('Driver Updated', $driver->name);
        $this->assertSame('livreur_prive', $driver->role);
        $this->assertSame('prive', $driver->driver_type);
        $this->assertSame('inactive', $driver->status);
        $this->assertSame('Piaggio Liberty', $driver->vehicle_name);
        $this->assertSame('12345678901234567890', $driver->bank_account_number);
        $this->assertNotNull($driver->deactivated_at);

        $this->assertDatabaseHas('driver_documents', [
            'driver_id' => $driver->id,
            'type' => 'contract',
            'status' => 'validated',
        ]);
        $this->assertDatabaseHas('driver_activity_logs', [
            'driver_id' => $driver->id,
            'type' => 'profile_updated',
        ]);
        $this->assertDatabaseHas('driver_activity_logs', [
            'driver_id' => $driver->id,
            'type' => 'status_updated',
        ]);
    }

    public function test_bank_account_number_must_contain_exactly_twenty_digits(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->from(route('admin.drivers.create'))->post(route('admin.drivers.store'), [
            'name' => 'Driver Invalid Bank',
            'email' => 'driver-invalid-bank@example.com',
            'role' => 'livreur',
            'driver_type' => 'independant',
            'vehicle_registration' => '999 TU 0000',
            'status' => 'active',
            'bank_account_number' => '12345',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);

        $response->assertRedirect(route('admin.drivers.create'));
        $response->assertSessionHasErrors('bank_account_number');
        $this->assertDatabaseMissing('users', [
            'email' => 'driver-invalid-bank@example.com',
        ]);
    }
}
