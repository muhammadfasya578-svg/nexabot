<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\ActivityLog;
use Symfony\Component\HttpFoundation\Response;

class AuditLog
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    /**
     * Handle tasks after the response has been sent to the browser.
     */
    public function terminate(Request $request, Response $response): void
    {
        if ($request->user() && $this->shouldLog($request)) {
            ActivityLog::create([
                'user_id' => $request->user()?->id,
                'action' => $request->method() . ' ' . $request->path(),
                'model_type' => null,
                'model_id' => null,
                'changes' => $request->all(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }
    }

    /**
     * Determine if request should be logged.
     */
    private function shouldLog(Request $request): bool
    {
        // Don't log GET requests
        if ($request->method() === 'GET') {
            return false;
        }

        // Don't log file uploads
        if ($request->path() === 'upload') {
            return false;
        }

        return true;
    }
}
