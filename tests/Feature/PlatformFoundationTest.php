<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_includes_platform_security_headers(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertHeader('X-Request-Id')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
    }

    public function test_platform_status_endpoint_reports_core_services(): void
    {
        $response = $this->get(route('platform.status'));

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure([
                'ok',
                'checked_at',
                'services' => [
                    'database' => ['ok', 'driver'],
                    'cache' => ['ok', 'store'],
                    'redis' => ['ok'],
                    'storage' => ['ok', 'disk', 'message'],
                    'queue' => ['ok', 'driver', 'message'],
                ],
            ]);
    }
}
