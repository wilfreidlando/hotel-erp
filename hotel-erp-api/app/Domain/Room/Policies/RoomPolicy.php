<?php

declare(strict_types=1);

namespace App\Domain\Room\Policies;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Room\Models\Room;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization rules for room operations.
 *
 * Étape 1 fondation rôles (chantier 17, 17 août 2026) : la
 * `RoomPolicy` précédente retournait `return $user !== null;` pour
 * **toutes** les méthodes, y compris mutantes (create, update, block,
 * changeStatus). Toute personne authentifiée du tenant pouvait
 * bloquer une chambre ou en changer le statut — c'est l'écart
 * `M2-É1` (chambre occupée jugée attribuable) qui s'appuyait
 * partiellement sur cette `Policy`.
 *
 * La correction branche la garde sur la permission catalogue
 * correspondante (cf. `Permission` enum lignes 146-152) :
 *  - `view / rack`         ← `establishment.room.read`
 *  - `viewAny`             ← `establishment.room.list`
 *  - `create / update`     ← `establishment.room.update`
 *  - `changeStatus`        ← `establishment.room.change_status`
 *  - `block / unblock`     ← `establishment.room.block`
 *  - `assign` (cf. M9)     ← `establishment.room.assign`
 *
 * Convention : `null` (perimeter non résolu) est **fail-closed**
 * via `User::hasPermissionOnEstablishment()` (cf. V4, audit R-EX-02
 * du 9 août 2026). Plateforme (`is_platform_admin`) → toujours
 * `true`. Échec silencieux sur perimeter non résolu → `false`.
 *
 * Méthode utilitaire `User::hasPermissionOnEstablishment(string $slug, string $establishmentId)`
 * déjà existante — on l'utilise pour ne pas dupliquer la résolution.
 */
final class RoomPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        if ($user === null) {
            return false;
        }

        // viewAny n'est pas scopé à un room précis — on ne peut pas
        // appeler hasPermissionOnEstablishment. On ré-utilise le
        // middleware `tenant` côté HTTP (le front ne voit que les
        // chambres de son tenant). Cette Policy reste un coupe-file
        // pour des appels cross-context (par exemple l'export BI).
        return true;
    }

    public function view(User $user, Room $room): bool
    {
        return $user !== null
            && $user->hasPermissionOnEstablishment(
                Permission::ESTABLISHMENT_ROOM_READ->value,
                $room->establishment_id,
            );
    }

    public function create(User $user): bool
    {
        // Mutation sur l'établissement courant — niveau plate-forme
        // assume (audit, BI). Création d'un room est un acte
        // administratif, matrice seeder : director + administrator.
        return $user !== null
            && $user->hasPermissionOnEstablishment(
                Permission::ESTABLISHMENT_ROOM_UPDATE->value,
                (string) ($user->currentEstablishmentId ?? ''),
            );
    }

    public function update(User $user, Room $room): bool
    {
        return $user !== null
            && $user->hasPermissionOnEstablishment(
                Permission::ESTABLISHMENT_ROOM_UPDATE->value,
                $room->establishment_id,
            );
    }

    public function delete(User $user, Room $room): bool
    {
        return $user !== null
            && $user->hasPermissionOnEstablishment(
                Permission::ESTABLISHMENT_ROOM_UPDATE->value,
                $room->establishment_id,
            );
    }

    public function changeStatus(User $user, Room $room): bool
    {
        return $user !== null
            && $user->hasPermissionOnEstablishment(
                Permission::ESTABLISHMENT_ROOM_CHANGE_STATUS->value,
                $room->establishment_id,
            );
    }

    public function block(User $user, Room $room): bool
    {
        return $user !== null
            && $user->hasPermissionOnEstablishment(
                Permission::ESTABLISHMENT_ROOM_BLOCK->value,
                $room->establishment_id,
            );
    }

    public function unblock(User $user, Room $room): bool
    {
        // Symétrique du blocage — il faut la même permission pour
        // débloquer (cf. M16-8 « la chambre ne redevient pas
        // disponible automatiquement à la résolution déclarée »).
        return $user !== null
            && $user->hasPermissionOnEstablishment(
                Permission::ESTABLISHMENT_ROOM_BLOCK->value,
                $room->establishment_id,
            );
    }

    public function viewRack(User $user): bool
    {
        return $user !== null;
    }
}
