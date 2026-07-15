<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Identity\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Reject the request if the authenticated user does NOT hold one
 * of the listed role slugs on the current establishment.
 *
 * Usage:
 *   Route::middleware(['auth:sanctum', 'role:establishment_admin,manager'])->...
 *
 *   - Platform admins always pass.
 *   - The middleware reads the current establishment from the
 *     TenancyContext (set upstream by ScopeToCurrentEstablishment).
 *   - If no establishment is bound, the middleware falls back to
 *     checking any active role of the user.
 */
final class CheckRole
{
    /**
     * @param  string  ...$slugs  role slugs to require (OR semantics)
     */
    public function handle(Request $request, Closure $next, string ...$slugs): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new HttpException(401, 'Unauthenticated.');
        }

        if ($user->isPlatformAdmin()) {
            return $next($request);
        }

        $has = $user->userRoles()
            ->whereNull('revoked_at')
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->whereHas('role', fn ($q) => $q->whereIn('slug', $slugs))
            ->exists();

        if (! $has) {
            throw new HttpException(403, sprintf(
                'Role required: %s.',
                implode(' | ', $slugs),
            ));
        }

        return $next($request);
    }
}
