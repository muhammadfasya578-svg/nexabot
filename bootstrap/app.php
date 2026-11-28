<?php

// Define signal constants if pcntl extension is not enabled/loaded
if (!defined('SIGINT')) {
    define('SIGINT', 2);
}
if (!defined('SIGTERM')) {
    define('SIGTERM', 15);
}
if (!defined('SIGTSTP')) {
    define('SIGTSTP', 20);
}

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$basePath = dirname(__DIR__);

return Application::configure(basePath: $basePath)
    ->withRouting(
        channels: __DIR__.'/../routes/channels.php',
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust all proxies (Docker / Nginx reverse proxy)
        $middleware->trustProxies(at: '*');

        $middleware->web(prepend: [
            \App\Http\Middleware\AdminSessionMiddleware::class,
        ]);

        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            return $request->is('admin', 'admin/*')
                ? route('admin.login')
                : route('login');
        });

        $middleware->alias([
            'admin.auth' => \App\Http\Middleware\EnsureAdminAuth::class,
            'verified' => \App\Http\Middleware\EnforceEmailVerification::class,
            'active.subscription' => \App\Http\Middleware\ActiveSubscription::class,
            'check.feature' => \App\Http\Middleware\CheckFeature::class,
            'check.onboarding' => \App\Http\Middleware\CheckOnboarding::class,
            'workspace.context' => \App\Http\Middleware\WorkspaceContextMiddleware::class,
            'permission' => \App\Http\Middleware\PermissionMiddleware::class,
            'client.portal' => \App\Http\Middleware\ClientPortalMiddleware::class,
            'check.ai.subscription' => \App\Http\Middleware\CheckAiSubscription::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'api/whatsapp/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
