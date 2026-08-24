<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Actions\AssignRoleAction;
use App\Domain\Identity\Actions\Inputs\AssignRoleInput;
use App\Domain\Identity\Actions\Inputs\RevokeRoleInput;
use App\Domain\Identity\Actions\RevokeRoleAction;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Identity\AssignRoleRequest;
use App\Http\Requests\Api\V1\Identity\RevokeRoleRequest;
use App\Http\Resources\Identity\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * User-Roles API (Module 4) — attribution/révocation de rôle sur un utilisateur.
 *
 * Le catalogue de rôles lui-même (list/show) est exposé par les contrôleurs
 * RBAC scopés par périmètre (EstablishmentRoleController, GroupRoleController,
 * PlatformRbacController) — jamais ici, pour éviter la fuite cross-scope
 * fermée en M4-É14 (ancien GET /establishment/roles non scopé).
 *
 *   - POST   /users/{id}/roles   — assign a role
 *   - DELETE /users/{id}/roles/{userRoleId} — revoke a role
 */
final class RoleController extends Controller
{
    public function assignRole(
        AssignRoleRequest $request,
        string $userId,
        AssignRoleAction $action,
    ): JsonResponse {
        $user = User::query()->findOrFail($userId);

        Gate::authorize('assignRole', $user);

        $input = AssignRoleInput::fromRequest($request);
        $userRole = $action->execute($input);

        return (new UserResource($user->refresh()->load('userRoles.role')))
            ->additional([
                'meta' => [
                    'user_role_id' => $userRole->id,
                ],
            ])
            ->response()
            ->setStatusCode(201);
    }

    public function revokeRole(
        RevokeRoleRequest $request,
        string $userId,
        string $userRoleId,
        RevokeRoleAction $action,
    ): JsonResponse {
        $userRole = UserRole::query()->with('user')->findOrFail($userRoleId);

        if ($userRole->user_id !== $userId) {
            abort(404, 'User role not found for this user.');
        }

        Gate::authorize('assignRole', $userRole->user);

        $action->execute(new RevokeRoleInput(
            user_role_id: (string) $userRole->id,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
            reason: $request->input('reason'),
        ));

        return (new UserResource($userRole->user->refresh()->load('userRoles.role')))
            ->response();
    }
}
