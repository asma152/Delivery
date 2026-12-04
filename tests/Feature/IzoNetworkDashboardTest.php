<?php

namespace Tests\Feature;

use App\Models\IzoNetworkPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class IzoNetworkDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_shipper_dashboards_render_active_izo_network_post(): void
    {
        Carbon::setTestNow('2026-05-18 10:00:00');

        try {
            $admin = User::factory()->create([
                'role' => 'admin',
            ]);

            $shipper = User::factory()->create([
                'role' => 'expediteur',
                'status' => 'active',
            ]);

            IzoNetworkPost::query()->create([
                'created_by' => $admin->id,
                'title' => 'Aid Moubarak',
                'message' => 'Aid Moubarak a toute l equipe Wassili Route.',
                'category' => 'aid',
                'is_published' => true,
                'published_at' => now()->subHours(2),
            ]);

            IzoNetworkPost::query()->create([
                'created_by' => $admin->id,
                'title' => 'Annonce expiree',
                'message' => 'Ce message ne doit plus apparaitre apres 24h.',
                'category' => 'general',
                'is_published' => true,
                'published_at' => now()->subHours(26),
            ]);

            $this->actingAs($admin)->get(route('admin.dashboard'))
                ->assertOk()
                ->assertSee('Wassili Network Live')
                ->assertSee('Aid Moubarak')
                ->assertDontSee('Annonce expiree');

            $this->actingAs($shipper)->get(route('shipper.dashboard'))
                ->assertOk()
                ->assertSee('Wassili Network Live')
                ->assertSee('Aid Moubarak')
                ->assertDontSee('Annonce expiree');
        } finally {
            Carbon::setTestNow();
        }
    }
}
