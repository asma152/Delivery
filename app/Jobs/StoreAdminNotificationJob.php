<?php

namespace App\Jobs;

use App\Models\AdminNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class StoreAdminNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public array $backoff = [5, 30, 120];

    public function __construct(public array $payload)
    {
        $this->afterCommit();
        $this->onQueue((string) config('platform.notifications.queue_name', 'notifications'));
        $this->payload['created_at'] = $this->payload['created_at'] ?? now();
        $this->payload['updated_at'] = $this->payload['updated_at'] ?? now();
    }

    public function handle(): AdminNotification
    {
        $notification = AdminNotification::create($this->payload);

        Log::channel('operations')->info('Admin notification stored from queued job.', [
            'notification_id' => $notification->id,
            'type' => $notification->type,
            'queue' => $this->queue,
        ]);

        return $notification;
    }

    public function failed(?Throwable $exception): void
    {
        Log::channel('queue')->error('Admin notification job failed.', [
            'type' => $this->payload['type'] ?? null,
            'title' => $this->payload['title'] ?? null,
            'exception' => $exception?->getMessage(),
        ]);
    }
}
