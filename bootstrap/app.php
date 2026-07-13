<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$basePath = dirname(__DIR__);

return Application::configure(basePath: $basePath)
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust all proxies (Docker / Nginx reverse proxy)
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'verified' => \App\Http\Middleware\EnforceEmailVerification::class,
            'active.subscription' => \App\Http\Middleware\ActiveSubscription::class,
            'check.feature' => \App\Http\Middleware\CheckFeature::class,
            'check.onboarding' => \App\Http\Middleware\CheckOnboarding::class,
            'workspace.context' => \App\Http\Middleware\WorkspaceContextMiddleware::class,
            'permission' => \App\Http\Middleware\PermissionMiddleware::class,
            'client.portal' => \App\Http\Middleware\ClientPortalMiddleware::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'api/tripay/callback',
            'api/midtrans/callback',
            'api/doku/callback',
            'api/whatsapp/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
