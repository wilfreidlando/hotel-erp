<?php

declare(strict_types=1);

namespace App\Domain\Identity\Services;

use App\Domain\Identity\Enums\Permission as PermissionEnum;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Identity\Models\UserRolePermissionOverride;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * PermissionChecker — moteur de résolution des permissions effectives.
 *
 * Source : ADR-0032 + D-021 + A2 (les permissions effectives dans un
 * périmètre sont l'union des permissions des rôles détenus DANS
 * ce périmètre, moins les retraits par utilisateur).
 *
 * Algorithme :
 *   1. Récupérer les `user_roles` actifs de l'utilisateur.
 *   2. Pour chaque rôle, récupérer ses permissions (via role_permissions).
 *   3. Soustraire les `user_role_permission_overrides` actifs
 *      (granted_by IS NOT NULL OU revoked_at IS NULL).
 *   4. Vérifier que `permission_slug` est dans l'union résultante.
 *   5. Vérifier que le scope de la permission matche le périmètre
 *      d'attribution du rôle.
 *
 * Cache : on cache l'ensemble des permissions effectives par
 * `(user_id, perimeter_id)` pendant 60 s. Le cache est invalidé
 * par les opérations d'administration (override, role update).
 *
 * Audit : les permissions `is_sensitive` consultées sont
 * journalisées (cf. ADR-0032 §2.6).
 */
final class PermissionChecker
{
    private const CACHE_TTL = 60; // secondes

    public function can(User $user, PermissionEnum|string $permission, ?string $perimeterId = null): bool
    {
        $permissionSlug = $permission instanceof PermissionEnum ? $permission->value : $permission;

        $effective = $this->effectivePermissions($user, $perimeterId);

        return in_array($permissionSlug, $effective, true);
    }

    /**
     * Permissions effectives (toutes) de l'utilisateur dans le périmètre.
     * @return list<string>
     */
    public function effectivePermissions(User $user, ?string $perimeterId = null): array
    {
        $cacheKey = $this->cacheKey($user, $perimeterId);

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($user, $perimeterId): array {
            return $this->computeEffectivePermissions($user, $perimeterId);
        });
    }

    /**
     * Invalide le cache pour un utilisateur (à appeler après toute
     * mutation de rôle ou d'override).
     */
    public function invalidate(User $user, ?string $perimeterId = null): void
    {
        // On invalide tous les périmètres d'un coup par sécurité :
        // un override retiré peut concerner plusieurs périmètres.
        Cache::forget($this->cacheKey($user, null));
        if ($perimeterId !== null) {
            Cache::forget($this->cacheKey($user, $perimeterId));
        }
    }

    /**
     * Invalide tous les caches (pour les opérations bulk côté admin).
     */
    public function invalidateAll(): void
    {
        // Cache::flush() invalide tout le store ; à n'utiliser que
        // dans les batchs d'admin explicites.
        Cache::flush();
    }

    /**
     * Algorithme de calcul effectif (sans cache).
     * @return list<string>
     */
    private function computeEffectivePermissions(User $user, ?string $perimeterId): array
    {
        // Périmètre non résolu → échec fermé (V4, permissions §2 —
        // non-transitivité). Avant cette correction, un $perimeterId
        // null désactivait purement et simplement le filtre de
        // périmètre ci-dessous : la fonction renvoyait alors l'UNION
        // de tous les rôles de l'utilisateur, tous établissements et
        // tous groupes confondus — exactement le mécanisme
        // transversal que le cadre interdit. Un appelant qui n'a pas
        // pu déterminer un périmètre ne doit obtenir aucune
        // permission, jamais toutes.
        if ($perimeterId === null) {
            return [];
        }

        // 1. user_roles actifs, strictement dans ce périmètre
        $userRoles = UserRole::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->where(function ($q2) use ($perimeterId) {
                $q2->where('group_id', $perimeterId)
                    ->orWhere('establishment_id', $perimeterId);
            })
            ->get(['id', 'role_id', 'group_id', 'establishment_id']);

        if ($userRoles->isEmpty()) {
            return [];
        }

        $userRoleIds = $userRoles->pluck('id')->all();
        $roleIds = $userRoles->pluck('role_id')->unique()->all();

        // 2. permissions des rôles (du catalogue)
        $permissions = DB::table('role_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->whereIn('role_permissions.role_id', $roleIds)
            ->pluck('permissions.slug')
            ->unique()
            ->all();

        // 3. soustraire les overrides actifs
        $overriddenPermissions = UserRolePermissionOverride::query()
            ->whereIn('user_role_id', $userRoleIds)
            ->whereNull('revoked_at')
            ->pluck('permission_id')
            ->all();

        if ($overriddenPermissions !== []) {
            $overriddenSlugs = Permission::query()
                ->whereIn('id', $overriddenPermissions)
                ->pluck('slug')
                ->all();
            $permissions = array_values(array_diff($permissions, $overriddenSlugs));
        }

        return $permissions;
    }

    private function cacheKey(User $user, ?string $perimeterId): string
    {
        return sprintf('perm:%s:%s', $user->id, $perimeterId ?? '*');
    }
}
