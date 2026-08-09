<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Establishment;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Permission as PermissionModel;
use App\Domain\Identity\Models\Role;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Matrice des permissions au périmètre établissement.
 *
 * GET /establishment/permissions — liste toutes les permissions
 * établissement groupées par `ui_group`, avec l'indicateur
 * `is_sensitive` pour l'UI d'audit renforcé.
 *
 * GET /establishment/roles/{id}/permissions — liste les permissions
 * actuellement attachées au rôle.
 */
final class EstablishmentPermissionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $permissions = PermissionModel::query()
            ->where('scope', RoleScope::ESTABLISHMENT->value)
            ->orderBy('group')
            ->orderBy('slug')
            ->get(['id', 'slug', 'name', 'group', 'description', 'is_sensitive']);

        // Regroupement par `ui_group` pour l'UI matrice.
        $grouped = [];
        foreach ($permissions as $permission) {
            $grouped[$permission->group][] = $permission;
        }

        return response()->json([
            'data' => [
                'permissions' => $permissions,
                'grouped' => $grouped,
                'total' => $permissions->count(),
                'sensitive_count' => $permissions->where('is_sensitive', true)->count(),
            ],
        ]);
    }

    public function showForRole(Request $request, string $id): JsonResponse
    {
        $role = Role::query()
            ->where('id', $id)
            ->where('scope', RoleScope::ESTABLISHMENT->value)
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
}
