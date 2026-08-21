<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Policies;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Services\PermissionChecker;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization rules for Establishment operations.
 *
 * Corrigé le 21 août 2026 (audit sécurité portail groupe — cf.
 * docs/01-metier/niveau-groupe/README.md §11) : ce contrôleur est
 * exposé UNIQUEMENT sous `routes/api.group.php` (préfixe
 * `group/establishments`, middleware `group.context`) — il n'existe
 * aucune route établissement ni plateforme qui l'appelle. Les
 * permissions vérifiées ici sont donc systématiquement du catalogue
 * `group.establishment.*` (permissions §4, niveau-groupe §3), jamais
 * une habilitation d'exploitation.
 *
 * Avant cette correction :
 *   - `create()` exigeait `isPlatformAdmin()` — réservé au staff
 *     éditeur, jamais vrai pour un responsable de groupe réel. Un
 *     vrai responsable de groupe recevait systématiquement un 403
 *     sur le bouton « Ajouter » de `/group/establishments`.
 *   - `view()`/`update()`/`delete()` vérifiaient une habilitation
 *     établissement **legacy** (`UserEstablishment.role IN
 *     ('admin','manager','director')`), sans aucun rapport avec un
 *     rôle groupe. Un lecteur consolidé légitime (aucune habilitation
 *     d'exploitation, par construction — P4) se voyait refuser
 *     l'accès au détail d'un établissement de SON PROPRE groupe.
 */
final class EstablishmentPolicy
{
    use HandlesAuthorization;

    public function __construct(
        private readonly PermissionChecker $permissions,
    ) {}

    /**
     * @param string|null $groupId Contexte groupe courant
     *   (`current_group_id`), transmis par le contrôleur via
     *   `Gate::authorize('viewAny', [Establishment::class, $groupId])`
     *   — une policy `viewAny` n'a pas d'objet établissement dont
     *   déduire le groupe.
     */
    public function viewAny(User $user, ?string $groupId = null): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }
        if ($groupId === null) {
            return false;
        }

        return $this->permissions->can($user, Permission::GROUP_ESTABLISHMENT_LIST, $groupId);
    }

    public function view(User $user, Establishment $establishment): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $this->permissions->can($user, Permission::GROUP_ESTABLISHMENT_READ, $establishment->group_id);
    }

    /**
     * @param string|null $groupId Voir `viewAny()`.
     */
    public function create(User $user, ?string $groupId = null): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }
        if ($groupId === null) {
            return false;
        }

        return $this->permissions->can($user, Permission::GROUP_ESTABLISHMENT_CREATE, $groupId);
    }

    public function update(User $user, Establishment $establishment): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $this->permissions->can($user, Permission::GROUP_ESTABLISHMENT_UPDATE, $establishment->group_id);
    }

    public function delete(User $user, Establishment $establishment): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        // Le catalogue de permissions ne porte pas de
        // `group.establishment.delete` — `destroy()` applique un
        // SoftDelete (le modèle utilise `SoftDeletes`), ce qui
        // correspond métier à un archivage (GR-5 : le groupe met en
        // pause ou archive un établissement, il ne le supprime
        // jamais physiquement). On s'aligne donc sur
        // `GROUP_ESTABLISHMENT_ARCHIVE`.
        return $this->permissions->can($user, Permission::GROUP_ESTABLISHMENT_ARCHIVE, $establishment->group_id);
    }

    public function manage(User $user, Establishment $establishment): bool
    {
        return $this->update($user, $establishment);
    }
}
