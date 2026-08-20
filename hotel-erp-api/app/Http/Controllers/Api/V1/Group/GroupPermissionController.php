<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Group;

use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Permission as PermissionModel;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Matrice des permissions au périmètre groupe.
 *
 * GET /group/permissions — liste toutes les permissions groupe
 * groupées par `ui_group`, avec l'indicateur `is_sensitive` pour
 * l'UI d'audit renforcé.
 *
 * Étape 1 fondation rôles (chantier 17, 17 août 2026) : introduit
 * l'endpoint qui manquait au périmètre groupe. Le contrôleur
 * miroir de `EstablishmentPermissionController` côté group. Le
 * contrôleur Plateforme (`PlatformRoleController`) n'expose pas
 * non plus cet endpoint seul — la matrice plateforme est embarquée
 * dans `/platform/roles`. À symétriser éventuellement.
 *
 * ADR-0037 §3.5 : UI matrice partagée entre les trois portails.
 */
final class GroupPermissionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $permissions = PermissionModel::query()
            ->where('scope', RoleScope::GROUP->value)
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
                'sensitive_count' => $permissions->where('is_sensitive', true)->count(),
            ],
        ]);
    }
}
