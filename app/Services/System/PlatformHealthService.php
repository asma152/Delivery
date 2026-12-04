<?php

namespace App\Services\System;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

class PlatformHealthService
{
    public function snapshot(): array
    {
        $services = [
            'database' => $this->databaseStatus(),
            'cache' => $this->cacheStatus(),
            'redis' => $this->redisStatus(),
            'storage' => $this->storageStatus(),
            'queue' => $this->queueStatus(),
        ];

        return [
            'ok' => collect($services)->every(fn (array $service) => $service['ok'] === true),
            'checked_at' => now()->toIso8601String(),
            'services' => $services,
        ];
    }

    private function databaseStatus(): array
    {
        try {
            DB::select('select 1 as ok');

            return [
                'ok' => true,
                'driver' => (string) DB::connection()->getDriverName(),
            ];
        } catch (Throwable) {
            return [
                'ok' => false,
                'driver' => (string) config('database.default'),
                'message' => 'Database unavailable.',
            ];
        }
    }

    private function cacheStatus(): array
    {
        $key = 'platform-health-check:' . now()->timestamp;

        try {
            $store = Cache::store(app()->runningUnitTests() ? 'array' : config('cache.default'));

            $store->put($key, 'ok', now()->addSeconds(30));
            $ok = $store->get($key) === 'ok';
            $store->forget($key);

            return [
                'ok' => $ok,
                'store' => app()->runningUnitTests() ? 'array' : (string) config('cache.default'),
            ];
        } catch (Throwable) {
            return [
                'ok' => false,
                'store' => app()->runningUnitTests() ? 'array' : (string) config('cache.default'),
                'message' => 'Cache unavailable.',
            ];
        }
    }

    private function storageStatus(): array
    {
        $storageOk = is_dir(storage_path()) && is_writable(storage_path());

        return [
            'ok' => $storageOk,
            'disk' => (string) config('filesystems.default', 'public'),
            'message' => $storageOk ? 'Storage ready.' : 'Storage is not writable.',
        ];
    }

    private function redisStatus(): array
    {
        $redisInUse = in_array((string) config('cache.default'), ['redis', 'failover'], true)
            || in_array((string) config('queue.default'), ['redis', 'failover'], true)
            || (string) config('session.driver') === 'redis';

        if (!$redisInUse) {
            return [
                'ok' => true,
                'enabled' => false,
                'message' => 'Redis not enabled for active runtime drivers.',
            ];
        }

        try {
            $connection = Redis::connection((string) config('database.redis.default.connection', 'default'));
            $pong = $connection->ping();

            return [
                'ok' => filled($pong),
                'enabled' => true,
                'message' => 'Redis reachable.',
            ];
        } catch (Throwable) {
            return [
                'ok' => false,
                'enabled' => true,
                'message' => 'Redis unavailable.',
            ];
        }
    }

    private function queueStatus(): array
    {
        $driver = (string) config('queue.default', 'sync');

        return [
            'ok' => $driver !== '',
            'driver' => $driver,
            'message' => $driver === 'sync'
                ? 'Queue is running in synchronous mode.'
                : 'Queue driver configured.',
        ];
    }
}
