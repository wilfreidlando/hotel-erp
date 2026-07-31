<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Domain\Identity\Models\Role;
use Illuminate\Http\Request;

/**
 * HOTFIX-CHECKLIST.md#c9 — RBAC enforcement in FormRequest.
 *
 * Replaces the placeholder `return true` in sensitive FormRequests
 * (financial, stock, room-assignment). The `auth:sanctum` middleware
 * alone is not sufficient — it only proves the user is logged in,
 * not that they have the right role on the right establishment.
 *
 * Convention:
 *   - All FormRequests that mutate money, stock or assignments must
 *     use `RequiresEstablishmentRole` and call `$this->requireRole(...)`.
 *   - The trait pulls the establishment_id from either:
 *       1. `establishment_id` in the request body
 *       2. The `X-Establishment-Id` header (set by ScopeToCurrentEstablishment)
 *       3. The TenancyContext (current establishment in request scope)
 *   - Then calls `User::hasRoleOn($establishmentId, $roleCode)` which
 *     joins user_roles × role_permissions × user_establishment.
 *
 * Returns `false` from `authorize()` if the role check fails → Laravel
 * throws AuthorizationException → bootstrap renders 403 with stable
 * error code INSUFFICIENT_PERMISSIONS (cf. ErrorCode enum).
 */
trait RequiresEstablishmentRole
{
    /**
     * Authorize the request: the authenticated user must hold at
     * least one of the given roles on the current establishment.
     *
     * @param  array<int, string>  $roleCodes  e.g. ['manager', 'receptionist']
     */
    protected function authorizeWithRoles(array $roleCodes): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $establishmentId = $this->resolveEstablishmentId();
        if ($establishmentId === null) {
            return false;
        }

        foreach ($roleCodes as $code) {
            if ($user->hasRoleOnEstablishment($code, $establishmentId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Pull establishment_id from the request body, header, or tenancy context.
     * The middleware order (auth:sanctum → ScopeToCurrentEstablishment)
     * guarantees one of these is populated by the time we get here.
     */
    private function resolveEstablishmentId(): ?string
    {
        $bodyId = $this->input('establishment_id');
        if (is_string($bodyId) && $bodyId !== '') {
            return $bodyId;
        }

        $headerId = $this->header('X-Establishment-Id');
        if (is_string($headerId) && $headerId !== '') {
            return $headerId;
        }

        $tenancy = app(\App\Support\Tenancy\Contracts\TenancyContext::class);
        return $tenancy->currentEstablishmentId();
    }

    /**
     * Helper to convert a role code to a Role model — needed because
     * `hasRoleOn` resolves the role by code.
     */
    private function resolveRole(string $code): ?Role
    {
        return Role::query()->where('code', $code)->first();
    }
}