<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_internal_admin_role_can_open_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_internal_operational_role_is_redirected_to_depot_space_from_admin_dashboard(): void
    {
        $operator = User::factory()->create([
            'role' => 'chef_stock',
        ]);

        // chef_stock est redirigé vers le tableau de bord dépôt (admin.depot-dashboard)
        $this->actingAs($operator)->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.depot-dashboard'));
    }

    public function test_chef_stock_dashboard_redirects_to_depot_space(): void
    {
        $operator = User::factory()->create([
            'role' => 'chef_stock',
        ]);

        // Le dashboard générique redirige chef_stock vers depot-dashboard
        $this->actingAs($operator)->get(route('dashboard'))
            ->assertRedirect(route('admin.depot-dashboard'));
    }

    public function test_expediteur_cannot_open_admin_dashboard(): void
    {
        $shipper = User::factory()->create([
            'role' => 'expediteur',
        ]);

        // Le middleware redirige les portails non-admin plutôt que de renvoyer 403
        $this->actingAs($shipper)->get(route('admin.dashboard'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_expediteur_dashboard_redirects_to_shipper_portal(): void
    {
        $shipper = User::factory()->create([
            'role' => 'expediteur',
        ]);

        $this->actingAs($shipper)->get(route('dashboard'))
            ->assertRedirect(route('shipper.dashboard'));
    }
}
