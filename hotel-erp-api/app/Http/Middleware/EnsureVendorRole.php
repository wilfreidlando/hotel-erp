<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Identity\Enums\VendorRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fine-grained vendor role gate (Sprint 6B-2).
 *
 * Replaces the all-or-nothing `EnsurePlatformAdmin` for routes
 * that should be reachable by a *subset* of the vendor team.
 *
 * Usage:
 *
 *   Route::middleware(['auth:sanctum', 'vendor:super_admin,finance'])
 *       ->prefix('platform/billing')
 *       ->group(...);
 *
 *   Route::middleware(['auth:sanctum', 'vendor:sales'])
 *       ->prefix('platform/pipeline')
 *       ->group(...);
 *
 * The middleware accepts a comma-separated list of allowed roles.
 * `super_admin` is always allowed regardless of the supplied list
 * (escape hatch for the platform owner).
 */
final class EnsureVendorRole
{
    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $user = $request->user();
        if ($user === null) {
            abort(401, 'Unauthenticated.');
        }
        if (! $user->isPlatformAdmin()) {
            abort(403, 'Accès réservé à l\'équipe plateforme.');
        }

        $role = $user->vendor_role instanceof VendorRole
            ? $user->vendor_role->value
            : (is_string($user->vendor_role) ? $user->vendor_role : null);

        // super_admin bypasses every role check.
        if ($role === VendorRole::SUPER_ADMIN->value) {
            return $next($request);
        }

        if ($role === null) {
            abort(403, 'Aucun rôle vendor assigné — contactez un super_admin.');
        }

        if (! in_array($role, $allowedRoles, true)) {
            abort(403, sprintf(
                'Votre rôle (%s) ne donne pas accès à cette ressource. Rôles requis : %s.',
                $role,
                implode(', ', $allowedRoles),
            ));
        }

        return $next($request);
    }
}
