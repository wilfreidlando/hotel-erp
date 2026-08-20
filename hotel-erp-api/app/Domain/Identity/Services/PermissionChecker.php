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
        $permissionEnum = $permission instanceof PermissionEnum ? $permission : PermissionEnum::tryFrom($permission);
        $permissionSlug = $permissionEnum?->value ?? $permission;

        $effective = $this->effectivePermissions($user, $perimeterId, $permissionEnum?->scope());

        return in_array($permissionSlug, $effective, true);
    }

    /**
     * Permissions effectives (toutes) de l'utilisateur dans le périmètre.
     *
     * `$scope` distingue le périmètre plateforme (ADR-0037) : il n'a
     * pas de `$perimeterId` — c'est un périmètre global, unique, sans
     * groupe ni établissement. Passé explicitement plutôt que déduit
     * de `$perimeterId === null`, pour ne jamais confondre « périmètre
     * plateforme, légitimement sans id » et « périmètre non résolu,
     * échec fermé » (V4).
     *
     * @return list<string>
     */
    public function effectivePermissions(User $user, ?string $perimeterId = null, ?RoleScope $scope = null): array
    {
        $cacheKey = $this->cacheKey($user, $scope === RoleScope::PLATFORM ? 'platform' : $perimeterId);

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($user, $perimeterId, $scope): array {
            return $this->computeEffectivePermissions($user, $perimeterId, $scope);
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
        Cache::forget($this->cacheKey($user, 'platform'));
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
    private function computeEffectivePermissions(User $user, ?string $perimeterId, ?RoleScope $scope): array
    {
        // Périmètre plateforme (ADR-0037) : global, sans groupe ni
        // établissement. `$perimeterId` n'a pas de sens ici — le seul
        // filtre est l'appartenance au périmètre plateforme du
        // rattachement lui-même (group_id ET establishment_id NULL,
        // cf. UserRole::perimeterScope()).
        if ($scope === RoleScope::PLATFORM) {
            $userRoles = UserRole::query()
                ->where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->whereNull('group_id')
                ->whereNull('establishment_id')
                ->get(['id', 'role_id', 'group_id', 'establishment_id']);

            return $this->permissionsForUserRoles($userRoles);
        }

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

        return $this->permissionsForUserRoles($userRoles);
    }

    /**
     * @param \Illuminate\Support\Collection<int, UserRole> $userRoles
     * @return list<string>
     */
    private function permissionsForUserRoles(\Illuminate\Support\Collection $userRoles): array
    {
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
