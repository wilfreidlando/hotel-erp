<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Platform;

use App\Domain\Identity\Enums\Permission as PermissionEnum;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API plateforme — matrice des permissions et des rôles (lecture).
 *
 * Le catalogue des 5 rôles système (`VendorRole`) reste fermé —
 * mais depuis D-046/ADR-0037, l'éditeur peut composer librement des
 * rôles **personnalisés** en plus du catalogue (voir
 * `PlatformRoleController` pour la mutation : create/update/delete).
 * Ce contrôleur-ci ne fait que lire — catalogue et personnalisés
 * confondus, `roles()` ne filtre pas sur `is_custom`.
 *
 * GET /platform/permissions             : matrice plateforme
 * GET /platform/roles                   : rôles plateforme (catalogue + personnalisés)
 * GET /platform/roles/{id}/permissions  : permissions d'un rôle
 * GET /platform/vendor-roles            : énumération VendorRole (catalogue système uniquement)
 */
final class PlatformRbacController extends Controller
{
    public function permissions(Request $request): JsonResponse
    {
        $permissions = Permission::query()
            ->where('scope', RoleScope::PLATFORM->value)
            ->orderBy('group')
            ->orderBy('slug')
            ->get(['id', 'slug', 'name', 'group', 'description', 'is_sensitive']);

        $grouped = [];
        foreach ($permissions as $permission) {
            $grouped[$permission->group][] = $permission;
        }

        return response()->json([
            'data' => [
                'permissions' => $permissions,
                'grouped' => $grouped,
                'total' => $permissions->count(),
            ],
        ]);
    }

    public function roles(Request $request): JsonResponse
    {
        // Un rôle catalogue déjà forké (ADR-0059) est exclu — le fork
        // (même nom affiché) le remplace dans la liste, jamais les
        // deux en double (§3.4). La plateforme est un périmètre
        // global : au plus un fork par rôle catalogue.
        $roles = Role::query()
            ->where('scope', RoleScope::PLATFORM->value)
            ->where(function ($q) {
                $q->where('is_custom', true)
                    ->orWhereNotExists(function ($sub) {
                        $sub->selectRaw('1')
                            ->from('roles as forks')
                            ->whereColumn('forks.forked_from_role_id', 'roles.id');
                    });
            })
            ->orderBy('priority', 'desc')
            ->orderBy('name')
            ->withCount('permissions')
            ->with('permissions:id') // Chantier 26 : évite le N+1 côté front (un GET par rôle)
            ->get();

        return response()->json(['data' => $roles]);
    }

    public function showRolePermissions(Request $request, string $id): JsonResponse
    {
        $role = Role::query()
            ->where('id', $id)
            ->where('scope', RoleScope::PLATFORM->value)
            ->first();
        if ($role === null) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'role_not_found', 'message' => 'Rôle introuvable.']],
            ], 404);
        }

        $permissions = $role->permissions()->orderBy('group')->orderBy('slug')->get();

        return response()->json([
            'data' => [
                'role' => $role,
                'permissions' => $permissions,
            ],
        ]);
    }

    public function vendorRoles(Request $request): JsonResponse
    {
        // L'éditeur du portail ne peut pas créer de nouveau rôle
        // plateforme (D-021). On expose l'enum pour information
        // (typage, UI).
        $roles = array_map(
            fn (VendorRole $r) => [
                'slug' => $r->value,
                'label' => $r->label(),
                'description' => $r->description(),
                'can_exercise_support_access' => $r->canExerciseSupportAccess(),
            ],
            VendorRole::catalog(),
        );

        return response()->json(['data' => $roles]);
    }
}
