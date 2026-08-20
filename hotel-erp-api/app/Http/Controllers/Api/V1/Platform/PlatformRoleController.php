<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Platform;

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
 * Gestion des rôles au périmètre plateforme (D-046, ADR-0037).
 *
 * Les 5 rôles catalogue (`VendorRole`) restent le vocabulaire par
 * défaut, système, non modifiables. En plus, l'équipe éditeur peut
 * composer librement des rôles personnalisés — même mécanisme que
 * groupe/établissement (`EstablishmentRoleController`,
 * `GroupRoleController`), étendu au périmètre plateforme qui n'a
 * pas d'owner (groupe/établissement) : c'est un périmètre global.
 *
 * La lecture du catalogue et de la matrice de permissions reste sur
 * `PlatformRbacController` (inchangé). Ce contrôleur n'ajoute que
 * les endpoints de mutation :
 *   POST   /platform/roles                  : crée un rôle personnalisé
 *   PATCH  /platform/roles/{id}/permissions : compose ses permissions
 *   DELETE /platform/roles/{id}             : supprime un rôle personnalisé
 */
final class PlatformRoleController extends Controller
{
    public function __construct(
        private readonly PermissionChecker $checker,
        private readonly CreateCustomRoleAction $createRole,
        private readonly UpdateRolePermissionsAction $updatePermissions,
        private readonly DeleteCustomRoleAction $deleteRole,
    ) {}

    public function store(CreateRoleRequest $request): JsonResponse
    {
        $this->assertCan($request, PermissionEnum::PLATFORM_ROLE_CREATE);

        $input = CreateCustomRoleInput::fromRequest($request);
        $role = $this->createRole->execute($input);

        return response()->json(['data' => $role->load('permissions')], 201);
    }

    public function updatePermissions(
        UpdateRolePermissionsRequest $request,
        string $id,
    ): JsonResponse {
        $this->assertCan($request, PermissionEnum::PLATFORM_ROLE_UPDATE);

        $input = UpdateRolePermissionsInput::fromRequest($request);
        $role = $this->updatePermissions->execute($input);

        return response()->json(['data' => $role]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->assertCan($request, PermissionEnum::PLATFORM_ROLE_DELETE);

        $role = Role::query()
            ->where('id', $id)
            ->where('scope', RoleScope::PLATFORM->value)
            ->where('is_custom', true)
            ->whereNull('owner_group_id')
            ->whereNull('owner_establishment_id')
            ->first();
        if ($role === null) {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'role_not_found',
                    'message' => 'Rôle personnalisé introuvable — un rôle catalogue ne peut pas être supprimé.',
                ]],
            ], 404);
        }

        $this->deleteRole->execute(
            role: $role,
            actorId: (string) $request->user()?->getAuthIdentifier(),
        );

        return response()->json(['data' => ['deleted' => true]]);
    }

    private function assertCan(Request $request, PermissionEnum $permission): void
    {
        $user = $request->user();
        if ($user === null) {
            abort(401);
        }
        // Périmètre plateforme : aucun id à résoudre, c'est un
        // périmètre global (cf. PermissionChecker::effectivePermissions).
        if (! $this->checker->can($user, $permission, null)) {
            throw new PermissionDeniedException($permission->value);
        }
    }
}
