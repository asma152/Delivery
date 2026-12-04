<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Vider le cache des paramètres app + reconstruire le catalogue des rôles
Artisan::command('platform:refresh-roles', function () {
    app(\App\Services\Settings\AppSettingsService::class)->clearSettingsCache();
    $catalog = \App\Support\Roles\RoleCatalog::all();
    $this->info('Catalogue des rôles rechargé : ' . count($catalog) . ' rôle(s).');
    foreach ($catalog as $key => $role) {
        $this->line("  ✓ [{$key}] {$role['label']} (portail: {$role['portal']})");
    }
})->purpose('Recharge le catalogue des rôles depuis les défauts + DB');

Artisan::command('platform:health-check {--fail-on-degraded}', function () {
    $snapshot = app(\App\Services\System\PlatformHealthService::class)->snapshot();

    Log::channel('operations')->info('Platform health snapshot generated.', $snapshot);
    $this->line(json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    if (!$snapshot['ok'] && $this->option('fail-on-degraded')) {
        return 1;
    }

    return 0;
})->purpose('Check platform health and optionally fail on degraded services.');

Artisan::command('platform:backup', function () {
    $result = app(\App\Services\System\PlatformBackupService::class)->createSnapshot();

    Log::channel('operations')->info('Platform backup snapshot created.', $result);
    $this->info('Snapshot cree: ' . $result['folder']);

    if ($result['archive_created']) {
        $this->line('Archive: ' . $result['archive_path']);
    } else {
        $this->warn('Archive zip non creee. Le manifest reste disponible.');
    }

    if (!$result['database_dump_included']) {
        $this->warn('La base de donnees applicative doit etre sauvegardee par l infrastructure pour ce driver.');
    }

    return 0;
})->purpose('Create a platform backup snapshot manifest and archive available app assets.');

// ── Maintenance production ──────────────────────────────────
// Santé plateforme toutes les 5 min
Schedule::command('platform:health-check --fail-on-degraded')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground();

// Backup quotidien à 2h du matin
Schedule::command('platform:backup')
    ->dailyAt('02:00')
    ->withoutOverlapping();

// Purge jobs échoués > 72h
Schedule::command('queue:prune-failed --hours=72')
    ->dailyAt('03:00');

// Purge sessions expirées (si driver = database)
Schedule::command('session:gc')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground();

// Purge cache expiré
Schedule::command('cache:prune-stale-tags')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground();

// Purge logs API vieux de 30 jours (table api_logs)
Schedule::call(function () {
    if (\Illuminate\Support\Facades\Schema::hasTable('api_logs')) {
        \Illuminate\Support\Facades\DB::table('api_logs')
            ->where('created_at', '<', now()->subDays(30))
            ->delete();
    }
})->dailyAt('04:00')->name('prune-api-logs')->withoutOverlapping();

// Purge notifications admin lues > 60 jours
Schedule::call(function () {
    if (\Illuminate\Support\Facades\Schema::hasTable('admin_notifications')) {
        \Illuminate\Support\Facades\DB::table('admin_notifications')
            ->where('is_read', true)
            ->where('created_at', '<', now()->subDays(60))
            ->delete();
    }
})->weeklyOn(0, '04:30')->name('prune-old-notifications')->withoutOverlapping();

