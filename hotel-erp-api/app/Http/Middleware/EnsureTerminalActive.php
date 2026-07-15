<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses requests from a revoked terminal. Used on every
 * offline-sync route and every terminal-only route.
 */
final class EnsureTerminalActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();

        if ($token && (bool) ($token->revoked ?? false)) {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'TERMINAL_REVOKED',
                    'message' => 'This terminal has been revoked. Contact your administrator.',
                ]],
            ], 401);
        }

        return $next($request);
    }
}
