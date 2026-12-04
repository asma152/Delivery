<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_driver_profile_uses_driver_shell(): void
    {
        $user = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
            'vehicle_registration' => 'TU-1234',
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk()
            ->assertSee('Mon profil')
            ->assertSee('Ma runsheet')
            ->assertSee('Configuration')
            ->assertDontSee('Supprimer mon compte')
            ->assertSee('Compte supervise');
    }

    public function test_hr_profile_uses_hr_shell(): void
    {
        $user = User::factory()->create([
            'role' => 'rh',
            'status' => 'active',
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk()
            ->assertSeeText('Profil RH')
            ->assertSeeText('Paie & salaire')
            ->assertSee('Contrats')
            ->assertSee('Documents');
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_extended_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create([
            'role' => 'expediteur',
            'phone' => null,
            'address' => null,
            'cin' => null,
            'vat_number' => null,
        ]);

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Hamidou Pro',
                'email' => 'hamidou.pro@example.com',
                'phone' => '+21655000000',
                'address' => 'Tunis Centre',
                'cin' => '12345678',
                'vat_number' => 'TVA-5500',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Hamidou Pro', $user->name);
        $this->assertSame('hamidou.pro@example.com', $user->email);
        $this->assertSame('+21655000000', $user->phone);
        $this->assertSame('Tunis Centre', $user->address);
        $this->assertSame('12345678', $user->cin);
        $this->assertSame('TVA-5500', $user->vat_number);
    }

    public function test_profile_photo_route_serves_uploaded_image(): void
    {
        Storage::fake('public');

        $path = UploadedFile::fake()
            ->image('avatar.jpg')
            ->store('profile-photos', 'public');

        $user = User::factory()->create([
            'profile_photo_path' => $path,
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('profile.photo', $user));

        $response->assertOk();
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_driver_cannot_delete_their_account_even_with_correct_password(): void
    {
        $user = User::factory()->create([
            'role' => 'livreur',
            'status' => 'active',
            'vehicle_registration' => 'DRV-7788',
        ]);

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response->assertForbidden();
        $this->assertNotNull($user->fresh());
    }
}
