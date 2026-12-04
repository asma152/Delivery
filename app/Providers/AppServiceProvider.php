<?php

namespace App\Providers;

use App\Services\Settings\AppSettingsService;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AppSettingsService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.clean');
        Paginator::defaultSimpleView('vendor.pagination.simple-clean');

        DB::whenQueryingForLongerThan(
            (int) config('platform.monitoring.slow_query_threshold_ms', 500),
            function (Connection $connection, QueryExecuted $event): void {
                Log::channel('performance')->warning('Slow database query detected.', [
                    'connection' => $connection->getName(),
                    'time_ms' => $event->time,
                    'sql' => $event->sql,
                ]);
            }
        );

        Queue::failing(function (JobFailed $event): void {
            Log::channel('queue')->error('Queued job failed.', [
                'connection' => $event->connectionName,
                'queue' => $event->job?->getQueue(),
                'job' => $event->job?->resolveName(),
                'exception' => $event->exception->getMessage(),
            ]);
        });

        View::composer('*', function ($view) {
            $view->with('appSettings', app(AppSettingsService::class)->viewData());
        });

        $this->configureRateLimiting();
    }

    /**
     * Rate limiting pour les endpoints API publics et authentifiés.
     * Protège contre les abus et garantit la tenue en charge (5000+ colis/jour).
     */
    private function configureRateLimiting(): void
    {
        // API publique : tracking + zones — 60 req/min par IP
        RateLimiter::for('api-public', function (Request $request) {
            return Limit::perMinute(60)
                ->by($request->ip())
                ->response(fn () => response()->json([
                    'error'   => 'Trop de requêtes. Réessayez dans un moment.',
                    'code'    => 'RATE_LIMIT_EXCEEDED',
                    'retry_after' => 60,
                ], 429));
        });

        // API shipper authentifiée : 300 req/min par token
        RateLimiter::for('api-shipper', function (Request $request) {
            $key = $request->header('X-Shipper-Token') ?? $request->ip();
            return Limit::perMinute(300)
                ->by($key)
                ->response(fn () => response()->json([
                    'error'   => 'Quota API dépassé. Contactez votre commercial.',
                    'code'    => 'API_QUOTA_EXCEEDED',
                    'retry_after' => 60,
                ], 429));
        });

        // Login : 10 tentatives/min par IP (anti brute-force)
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(10)
                ->by($request->ip());
        });

        // Actions sensibles (génération token, import paiement)
        RateLimiter::for('sensitive-actions', function (Request $request) {
            return Limit::perMinute(20)
                ->by(optional($request->user())->id ?? $request->ip());
        });
    }
}

