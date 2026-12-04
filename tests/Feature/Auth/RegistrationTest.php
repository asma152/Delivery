<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'prenom' => 'Platform',
            'email' => 'test@example.com',
            'role' => 'expediteur',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        // Les expéditeurs sont redirigés vers la page d'attente (statut 'pending')
        $response->assertRedirect(route('shipper.pending'));
        $this->assertDatabaseHas(User::class, [
            'email' => 'test@example.com',
            'role' => 'expediteur',
        ]);
    }
}
