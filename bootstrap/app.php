<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\App\Http\Middleware\ConfigureRemoteAccessContext::class);
        $middleware->append(\App\Http\Middleware\AttachRequestContext::class);
        $middleware->append(\App\Http\Middleware\ApplyPlatformSecurityHeaders::class);

        // Désactiver CSRF pour les endpoints API
        $middleware->validateCsrfTokens(except: [
            'api/v1/*',
        ]);

        $middleware->alias([
            'role'        => \App\Http\Middleware\EnsureUserHasAnyRole::class,
            'api.shipper' => \App\Http\Middleware\ValidateShipperApiToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        // ── Pages d'erreur personnalisées IZO Delivery ─────────────────
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) return null;
            return response()->view('errors.404', ['exception' => $e], 404);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) return null;
            return response()->view('errors.403', ['exception' => $e], 403);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) return null;
            return response()->view('errors.429', ['exception' => $e], 429);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) return null;
            return response()->view('errors.503', ['exception' => $e], 503);
        });

        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) return null;
            return response()->view('errors.419', ['exception' => $e], 419);
        });

        // Erreurs 500 génériques (uniquement en production, Whoops reste actif en dev)
        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) return null;
            if (config('app.debug')) return null;
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException) return null;
            return response()->view('errors.500', ['exception' => $e], 500);
        });

    })->create();