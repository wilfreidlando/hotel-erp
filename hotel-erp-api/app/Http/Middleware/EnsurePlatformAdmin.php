<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Platform-admin guard for /api/v1/platform/* routes.
 *
 * The role check is duplicated client-side in
 * {@see \App\Http\Controllers\Controller} via {@see PlatformShell} —
 * but the server is the source of truth. We refuse 403 to any
 * authenticated user who is NOT `is_platform_admin`.
 *
 * Place AFTER `auth:sanctum` in the route group.
 */
final class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            abort(401, 'Authentification requise.');
        }
        if (! $user->isPlatformAdmin()) {
            abort(403, 'Réservé aux administrateurs de la plateforme.');
        }
        return $next($request);
    }
}
