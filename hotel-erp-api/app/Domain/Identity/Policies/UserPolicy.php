<?php

declare(strict_types=1);

namespace App\Domain\Identity\Policies;

use App\Domain\Identity\Enums\EstablishmentRole;
use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization rules for User operations (Module 4).
 *
 * Étape 1 fondation rôles (chantier 17, 17 août 2026) : la
 * `UserPolicy` précédente référençait des slugs legacy (`'super_admin'`,
 * `'group_admin'`, `'establishment_admin'`, `'manager'`) qui ne
 * matchent pas le catalogue canonique trois enums (`VendorRole`,
 * `GroupRole`, `EstablishmentRole`). En particulier `'manager'` et
 * `'establishment_admin'` n'existent dans aucun enum — l'admin d'un
 * établissement était **inconnu** de cette Policy.
 *
 * Convention : à chaque scope, on liste l'enum qui détient
 * l'équivalent fonctionnel. Pour la garde établissement, l'enum
 * pertinent est `EstablishmentRole` (cf. matrice seeder : `DIRECTOR`
 * + `ADMINISTRATOR` ont la permission catalogue `establishment.user.invite`).
 *
 * `viewAny` reste large : l'utilisateur authentifié voit ses
 * collaborateurs du tenant — borne par `tenant` (middleware HTTP).
 * `delete` garde fail-closed sur l'auto-suppression (G3) et l'admin
 * effectif.
 *
 * Règle gouvernance (D-021-but-rbac) : la `Policy` ne contient
 * **que** des slugs d'enum. Aucun littéral.
 */
final class UserPolicy
{
    use HandlesAuthorization;

    /** Établissement : `DIRECTOR` + `ADMINISTRATOR` peuvent mutation. */
    private const ESTABLISHMENT_MUTATING_ROLES = [
        EstablishmentRole::DIRECTOR->value,
        EstablishmentRole::ADMINISTRATOR->value,
    ];

    /** Groupe : `GROUP_ADMIN` peut mutation sur l'ensemble du groupe. */
    private const GROUP_MUTATING_ROLES = [
        GroupRole::GROUP_ADMIN->value,
    ];

    /** Plateforme : `SUPER_ADMIN` peut tout. */
    private const PLATFORM_MUTATING_ROLES = [
        VendorRole::SUPER_ADMIN->value,
    ];

    public function viewAny(User $user): bool
    {
        return $user !== null;
    }

    public function view(User $user, User $target): bool
    {
        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        if ($user->id === $target->id) {
            return true;
        }

        return $this->sharesAnyEstablishmentWithAdminRole($user, $target);
    }

    public function create(User $user): bool
    {
        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        return $this->hasAnyAdminRoleOnCurrentTenant($user);
    }

    public function update(User $user, User $target): bool
    {
        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        if ($user->id === $target->id) {
            // Self-service for the basic fields.
            return true;
        }

        return $this->sharesAnyEstablishmentWithAdminRole($user, $target);
    }

    public function delete(User $user, User $target): bool
    {
        if ($user->id === $target->id) {
            return false; // no self-delete
        }

        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        return $this->sharesAnyEstablishmentWithAdminRole($user, $target);
    }

    public function resetPassword(User $user, User $target): bool
    {
        return $this->update($user, $target);
    }

    public function assignRole(User $user, User $target): bool
    {
        return $this->update($user, $target);
    }

    private function isPlatformAdmin(User $user): bool
    {
        return $user->isPlatformAdmin();
    }

    /**
     * Retourne `true` si l'utilisateur porte l'un des rôles mutants
     * aux trois périmètres (établissement, groupe ou plateforme).
     * Symétrie des Policy : un seul helper, trois ensembles
     * d'enums, l'OR est sur l'union. C'est le contrat RBAC pour
     * « qui peut créer / modifier des utilisateurs ».
     */
    private function hasAnyAdminRoleOnCurrentTenant(User $user): bool
    {
        $slugs = array_merge(
            self::PLATFORM_MUTATING_ROLES,
            self::GROUP_MUTATING_ROLES,
            self::ESTABLISHMENT_MUTATING_ROLES,
        );

        return $user->userRoles()
            ->whereNull('revoked_at')
            ->whereHas('role', fn ($q) => $q->whereIn('slug', $slugs))
            ->exists();
    }

    /**
     * Retourne `true` si l'utilisateur partage un établissement avec
     * la cible ET y porte un rôle mutant. Sert à l'auto-attribution
     * (G3) — un directeur ne peut pas s'auto-attribuer un rôle
     * supérieur, mais un directeur d'un autre établissement non plus.
     */
    private function sharesAnyEstablishmentWithAdminRole(User $actor, User $target): bool
    {
        $adminEstablishmentIds = $actor->userRoles()
            ->whereNull('revoked_at')
            ->whereHas('role', fn ($q) => $q->whereIn('slug', self::ESTABLISHMENT_MUTATING_ROLES))
            ->pluck('establishment_id')
            ->all();

        if ($adminEstablishmentIds === []) {
            return false;
        }

        return $target->userRoles()
            ->whereIn('establishment_id', $adminEstablishmentIds)
            ->exists();
    }
}
