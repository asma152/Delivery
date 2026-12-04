<?php

namespace Tests\Feature;

use Tests\TestCase;

class ViteAssetDeliveryTest extends TestCase
{
    public function test_remote_hosts_use_compiled_assets_even_when_hot_file_exists(): void
    {
        $hotFile = public_path('hot');
        $originalHotContents = is_file($hotFile) ? file_get_contents($hotFile) : null;

        file_put_contents($hotFile, 'http://[::1]:5173');

        try {
            $response = $this
                ->withServerVariables([
                    'HTTP_HOST' => '127.0.0.1:8000',
                    'HTTP_X_FORWARDED_HOST' => 'pulling-arts-cleaner-reduction.trycloudflare.com',
                    'HTTP_X_FORWARDED_PROTO' => 'https',
                ])
                ->get('/login');

            $response->assertOk();
            $response->assertDontSee('http://[::1]:5173', false);
            $response->assertSee('/build/assets/', false);
            $response->assertSee('https://pulling-arts-cleaner-reduction.trycloudflare.com/login', false);
            $response->assertDontSee('http://localhost/login', false);
        } finally {
            if ($originalHotContents === null) {
                @unlink($hotFile);
            } else {
                file_put_contents($hotFile, $originalHotContents);
            }
        }
    }

    public function test_unreachable_vite_server_falls_back_to_compiled_assets(): void
    {
        $hotFile = public_path('hot');
        $originalHotContents = is_file($hotFile) ? file_get_contents($hotFile) : null;

        file_put_contents($hotFile, 'http://127.0.0.1:65530');

        try {
            $response = $this->get('/login');

            $response->assertOk();
            $response->assertDontSee('http://127.0.0.1:65530', false);
            $response->assertSee('/build/assets/', false);
        } finally {
            if ($originalHotContents === null) {
                @unlink($hotFile);
            } else {
                file_put_contents($hotFile, $originalHotContents);
            }
        }
    }
}
