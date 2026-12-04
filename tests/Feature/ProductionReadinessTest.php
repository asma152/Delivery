<?php

namespace Tests\Feature;

use App\Jobs\StoreAdminNotificationJob;
use App\Models\Order;
use App\Services\Notifications\AdminNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_notifications_can_be_queued_for_async_processing(): void
    {
        Queue::fake();

        config([
            'platform.notifications.queue' => true,
            'platform.notifications.force_sync_in_tests' => false,
            'queue.default' => 'database',
        ]);

        $order = Order::factory()->create([
            'order_status' => 'En attente',
        ]);

        app(AdminNotificationService::class)->forOrderStatus(
            $order,
            'En attente',
            'En livraison'
        );

        Queue::assertPushed(StoreAdminNotificationJob::class, function (StoreAdminNotificationJob $job) use ($order) {
            return ($job->payload['order_id'] ?? null) === $order->id
                && ($job->payload['type'] ?? null) === 'in_delivery';
        });
    }

    public function test_platform_backup_command_creates_snapshot_manifest(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        config([
            'platform.backup.disk' => 'local',
            'platform.backup.path' => 'backups/test-suite',
        ]);

        $exitCode = Artisan::call('platform:backup');

        $this->assertSame(0, $exitCode);

        $files = Storage::disk('local')->allFiles('backups/test-suite');

        $this->assertNotEmpty($files);
        $this->assertTrue(collect($files)->contains(fn (string $file) => str_ends_with($file, 'manifest.json')));
    }
}
