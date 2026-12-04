<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Settings\AppSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommercialPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_commercial_role_keeps_its_portal_in_settings_catalog(): void
    {
        $roles = app(AppSettingsService::class)->roleCatalog();

        $this->assertSame('commercial', $roles['commercial']['portal'] ?? null);
    }

    public function test_commercial_user_can_open_commercial_dashboard(): void
    {
        $commercial = User::factory()->create([
            'role' => 'commercial',
            'status' => 'active',
        ]);

        $this->actingAs($commercial)
            ->get(route('commercial.dashboard'))
            ->assertOk()
            ->assertSee('Tableau de bord');
    }
}
