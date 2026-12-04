<?php

return [
    'monitoring' => [
        'slow_query_threshold_ms' => (int) env('SLOW_QUERY_THRESHOLD_MS', 500),
    ],

    'notifications' => [
        'queue' => env('PLATFORM_QUEUE_NOTIFICATIONS', true),
        'force_sync_in_tests' => env('PLATFORM_SYNC_NOTIFICATIONS_IN_TESTS', true),
        'queue_name' => env('PLATFORM_NOTIFICATIONS_QUEUE', 'notifications'),
    ],

    'backup' => [
        'disk' => env('PLATFORM_BACKUP_DISK', 'local'),
        'path' => env('PLATFORM_BACKUP_PATH', 'backups/platform'),
        'retention_days' => (int) env('PLATFORM_BACKUP_RETENTION_DAYS', 14),
        'include_public_disk' => env('PLATFORM_BACKUP_INCLUDE_PUBLIC_DISK', true),
    ],
];
