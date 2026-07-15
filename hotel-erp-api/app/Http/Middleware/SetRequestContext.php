<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Establishes a per-request context: request ID (for log correlation),
 * tenancy disabled flag (for admin paths), and structured log bindings.
 */
final class SetRequestContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $request->headers->get('X-Request-Id') ?? (string) Str::uuid();
        $request->headers->set('X-Request-Id', $requestId);

        // Bind the request ID for log correlation throughout the request
        \Log::shareContext(['request_id' => $requestId]);

        // Reset any stale tenancy between async jobs / Octane requests
        app(\App\Support\Tenancy\Contracts\TenancyContext::class)->reset();

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }
}
