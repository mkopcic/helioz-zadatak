<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Writes one line per API request to the application log (laravel.log): method, path, status and duration.
 *
 * Rejected requests are logged as warnings with their validation errors, so attempts that change
 * nothing (for example a parent that would create a cycle) are visible as well.
 */
class LogApiRequests
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = hrtime(true);

        $response = $next($request);

        $status = $response->getStatusCode();
        $context = [
            'status' => $status,
            'duration_ms' => round((hrtime(true) - $startedAt) / 1_000_000, 1),
            'ip' => $request->ip(),
        ];

        if ($status === Response::HTTP_UNPROCESSABLE_ENTITY) {
            $context['errors'] = json_decode((string) $response->getContent(), true)['errors'] ?? [];
        }

        $level = match (true) {
            $status >= 500 => 'error',
            $status >= 400 => 'warning',
            default => 'info',
        };

        Log::log($level, "API {$request->method()} /{$request->path()} {$status}", $context);

        return $response;
    }
}
