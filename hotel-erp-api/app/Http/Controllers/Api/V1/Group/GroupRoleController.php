<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Group;

use App\Domain\Identity\Actions\CreateCustomRoleAction;
use App\Domain\Identity\Actions\DeleteCustomRoleAction;
use App\Domain\Identity\Actions\Inputs\CreateCustomRoleInput;
use App\Domain\Identity\Actions\Inputs\UpdateRolePermissionsInput;
use App\Domain\Identity\Actions\UpdateRolePermissionsAction;
use App\Domain\Identity\Enums\Permission as PermissionEnum;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Services\PermissionChecker;
use App\Http\Controllers\Controller;
use App\Http\Exceptions\PermissionDeniedException;
use App\Http\Requests\Api\V1\Identity\Rbac\CreateRoleRequest;
use App\Http\Requests\Api\V1\Identity\Rbac\UpdateRolePermissionsRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Gestion des rôles au périmètre groupe.
 *
 * ADR-0032 — Le responsable de groupe peut créer des rôles custom
 * (max 50 par groupe). Les rôles catalogue sont fermés et gérés
 * par la plateforme.
 *
 * Les endpoints suivent la même structure que l'établissement.
 */
final class GroupRoleController extends Controller
{
    public function __construct(
        private readonly PermissionChecker $checker,
        private readonly CreateCustomRoleAction $createRole,
        private readonly UpdateRolePermissionsAction $updatePermissions,
        private readonly DeleteCustomRoleAction $deleteRole,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $groupId = $this->resolveGroupId($request);
        if ($groupId === null) {
            return $this->error('group_context_missing', 403);
        }

        $roles = Role::query()
            ->where('scope', RoleScope::GROUP->value)
            ->where(function ($q) use ($groupId) {
                $q->where(function ($q2) {
                    $q2->where('is_custom', false)->whereNull('owner_group_id');
                })->orWhere('owner_group_id', $groupId);
            })
            ->withCount('permissions')
            ->orderBy('is_custom')
            ->orderBy('priority', 'desc')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $roles]);
    }

    public function store(CreateRoleRequest $request): JsonResponse
    {
        $groupId = $this->resolveGroupId($request);
        if ($groupId === null) {
            return $this->error('group_context_missing', 403);
        }

        $this->assertCan($request, PermissionEnum::GROUP_ROLE_CREATE);

        $input = CreateCustomRoleInput::fromRequest($request);
        $role = $this->createRole->execute($input);

        return response()->json(['data' => $role->load('permissions')], 201);
    }

    public function updatePermissions(
        UpdateRolePermissionsRequest $request,
        string $id,
    ): JsonResponse {
        $groupId = $this->resolveGroupId($request);
        if ($groupId === null) {
            return $this->error('group_context_missing', 403);
        }

        $this->assertCan($request, PermissionEnum::GROUP_ROLE_UPDATE);

        $role = Role::query()
            ->where('id', $id)
            ->where('scope', RoleScope::GROUP->value)
            ->where(function ($q) use ($groupId) {
                $q->where(function ($q2) {
                    $q2->where('is_custom', false)->whereNull('owner_group_id');
                })->orWhere('owner_group_id', $groupId);
            })
            ->first();
        if ($role === null) {
            return $this->error('role_not_found', 404);
        }

        $payload = $request->validated();
        $input = new UpdateRolePermissionsInput(
            role_id: $role->id,
            owner_establishment_id: null,
            remove: $payload['remove'] ?? [],
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
        $role = $this->updatePermissions->execute($input);

        return response()->json(['data' => $role]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $groupId = $this->resolveGroupId($request);
        if ($groupId === null) {
            return $this->error('group_context_missing', 403);
        }

        $this->assertCan($request, PermissionEnum::GROUP_ROLE_DELETE);

        // Catalogue (is_custom=false, owner_group_id=NULL) OU
        // custom de ce groupe. L'action refusera le catalogue (422).
        $role = Role::query()
            ->where('id', $id)
            ->where('scope', RoleScope::GROUP->value)
            ->where(function ($q) use ($groupId) {
                $q->where(function ($q2) {
                    $q2->where('is_custom', false)->whereNull('owner_group_id');
                })->orWhere('owner_group_id', $groupId);
            })
            ->first();
        if ($role === null) {
            return $this->error('role_not_found', 404);
        }

        $this->deleteRole->execute(
            role: $role,
            establishmentId: $groupId,
            actorId: (string) $request->user()?->getAuthIdentifier(),
        );

        return response()->json(['data' => ['deleted' => true]]);
    }

    private function resolveGroupId(Request $request): ?string
    {
        $attr = $request->attributes->get('current_group_id');
        return $attr !== null ? (string) $attr : null;
    }

    private function assertCan(Request $request, PermissionEnum $permission): void
    {
        $user = $request->user();
        if ($user === null) {
            abort(401);
        }
        $groupId = $this->resolveGroupId($request);
        if (! $this->checker->can($user, $permission, $groupId)) {
            throw new PermissionDeniedException($permission->value);
        }
    }

    private function error(string $code, int $status, ?string $message = null): JsonResponse
    {
        return response()->json([
            'data' => null,
            'errors' => [[
                'code' => $code,
                'message' => $message ?? $code,
            ]],
        ], $status);
    }
}
