<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Identity\Models\User;
use App\Support\Tenancy\Contracts\TenancyContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Reject the request if the authenticated user does NOT have the
 * listed permission slug(s) on the current establishment.
 *
 * Usage:
 *   Route::middleware(['auth:sanctum', 'permission:users.manage'])->...
 *
 *   - Platform admins always pass.
 *   - The permission is resolved from the user's active
 *     `user_roles` rows on the bound establishment.
 *   - If no establishment is bound (e.g. global endpoint), the
 *     middleware falls back to checking any active role that
 *     grants the permission.
 */
final class CheckPermission
{
    /**
     * @param  string  ...$slugs  permission slugs to require (OR semantics)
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

        $context = app(TenancyContext::class);
        $establishmentId = $context->currentEstablishmentId();

        $grantedSlugs = $establishmentId !== null
            ? $user->permissionSlugsOnEstablishment($establishmentId)
            : $this->globalPermissionSlugs($user);

        $intersect = array_intersect($slugs, $grantedSlugs);

        if ($intersect === []) {
            throw new HttpException(403, sprintf(
                'Permission required: %s.',
                implode(' | ', $slugs),
            ));
        }

        return $next($request);
    }

    /**
     * @return array<int, string>
     */
    private function globalPermissionSlugs(User $user): array
    {
        return $user->userRoles()
            ->whereNull('revoked_at')
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->with('role.permissions')
            ->get()
            ->flatMap(fn ($ur) => $ur->role?->permissionSlugs() ?? [])
            ->unique()
            ->values()
            ->all();
    }
}
