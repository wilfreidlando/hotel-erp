<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Actions\AssignRoleAction;
use App\Domain\Identity\Actions\Inputs\AssignRoleInput;
use App\Domain\Identity\Actions\Inputs\RevokeRoleInput;
use App\Domain\Identity\Actions\RevokeRoleAction;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Identity\AssignRoleRequest;
use App\Http\Requests\Api\V1\Identity\RevokeRoleRequest;
use App\Http\Resources\Identity\RoleResource;
use App\Http\Resources\Identity\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Gate;

/**
 * Roles & User-Roles API (Module 4).
 *
 *   - GET    /roles              — list role catalogue
 *   - GET    /roles/{id}         — show one role
 *   - POST   /users/{id}/roles   — assign a role
 *   - DELETE /users/{id}/roles/{userRoleId} — revoke a role
 */
final class RoleController extends Controller
{
public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Role::class);

        $query = Role::query()
            ->with(['permissions'])
            ->when($request->query('slug'), fn ($q, $slug) => $q->where('slug', $slug))
            ->orderBy('priority')
            ->orderBy('name');

        return RoleResource::collection($query->cursorPaginate(50))->response();
    }

    public function show(string $id): JsonResponse
    {
        $role = Role::query()->with(['permissions'])->findOrFail($id);

        Gate::authorize('view', $role);

        return (new RoleResource($role))->response();
    }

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
