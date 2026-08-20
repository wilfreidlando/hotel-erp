<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Policies;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\RoomCategory\Models\RoomCategory;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization rules for room category operations.
 *
 * Étape 1 fondation rôles (chantier 17, 17 août 2026) : la
 * `RoomCategoryPolicy` précédente retournait `return true;` pour
 * `viewAny` / `view` (n'importe qui lit) et `return $user !== null;`
 * pour les mutations. Toute personne authentifiée du tenant pouvait
 * créer/modifier/supprimer une catégorie — un crime de configuration
 * commerciale.
 *
 * L'audit a documenté l'absence de `establishment.room_category.*`
 * dans le catalogue `Permission`. Faute d'avoir créé ce sous-jacob,
 * on réutilise `establishment.config.update` (mutations) et
 * `establishment.config.read` (lecture) — la gestion des catégories
 * est un acte de configuration commerciale (cf. `M04-administration-securite.md`,
 * matrice seeder `administrator` + `director`).
 *
 * Lecture universelle (vue catalogue) — conforme à `permissions.md
 * §4 « Le plan des chambres lisible par tout le personnel »`.
 * Mutation restreinte à director + administrator.
 */
final class RoomCategoryPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        // Lecture universelle — le catalogue de catégories est
        // partagé au sein d'un établissement, le middleware `tenant`
        // côté HTTP borne les fuites cross-tenant.
        return true;
    }

    public function view(User $user, RoomCategory $category): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user !== null
            && $user->hasPermissionOnEstablishment(
                Permission::ESTABLISHMENT_CONFIG_UPDATE->value,
                (string) ($user->currentEstablishmentId() ?? ''),
            );
    }

    public function update(User $user, RoomCategory $category): bool
    {
        return $user !== null
            && $user->hasPermissionOnEstablishment(
                Permission::ESTABLISHMENT_CONFIG_UPDATE->value,
                $category->establishment_id,
            );
    }

    public function delete(User $user, RoomCategory $category): bool
    {
        return $user !== null
            && $user->hasPermissionOnEstablishment(
                Permission::ESTABLISHMENT_CONFIG_UPDATE->value,
                $category->establishment_id,
            );
    }

    public function manageEquipment(User $user, RoomCategory $category): bool
    {
        return $user !== null
            && $user->hasPermissionOnEstablishment(
                Permission::ESTABLISHMENT_CONFIG_UPDATE->value,
                $category->establishment_id,
            );
    }

    public function uploadPhoto(User $user, RoomCategory $category): bool
    {
        return $user !== null
            && $user->hasPermissionOnEstablishment(
                Permission::ESTABLISHMENT_CONFIG_UPDATE->value,
                $category->establishment_id,
            );
    }
}
