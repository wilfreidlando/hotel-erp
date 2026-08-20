<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\UpdateRolePermissionsInput;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Events\RolePermissionsUpdated;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Support\BaseAction;
use Illuminate\Validation\ValidationException;

/**
 * ADR-0032 + ADR-0037 — Compose librement les permissions d'un rôle
 * personnalisé (D-046 : ajout ET retrait, aux trois périmètres).
 *
 * Garde-fous :
 *   - Seul un rôle **personnalisé** (`is_custom = true`) du
 *     périmètre et du propriétaire (groupe/établissement/plateforme)
 *     de l'appelant peut être modifié. Un rôle catalogue
 *     (`is_custom = false`) n'est **jamais** trouvé par cette
 *     action — corrige un défaut antérieur où la requête matchait
 *     aussi le rôle catalogue partagé (owner NULL), permettant à un
 *     établissement de muter silencieusement la définition globale
 *     d'un rôle vue par tous les autres établissements.
 *   - Toute permission ajoutée ou retirée doit appartenir au
 *     périmètre exact du rôle — jamais une permission d'un autre
 *     périmètre (cloisonnement structurel, ADR-0037 §4).
 */
final class UpdateRolePermissionsAction extends BaseAction
{
    public function execute(UpdateRolePermissionsInput $input): Role
    {
        return $this->transaction(function () use ($input): Role {
            $role = $this->findRole($input->scope, $input->role_id, $input->owner_id);
            if ($role === null) {
                throw ValidationException::withMessages([
                    'id' => 'Rôle introuvable dans ce périmètre, ou rôle catalogue (non modifiable directement).',
                ]);
            }

            if ($input->add === [] && $input->remove === []) {
                throw ValidationException::withMessages([
                    'add' => 'Aucune modification à effectuer.',
                ]);
            }

            $added = [];
            if ($input->add !== []) {
                $addIds = Permission::query()
                    ->whereIn('slug', $input->add)
                    ->where('scope', $input->scope->value)
                    ->pluck('id')
                    ->all();

                if (count($addIds) !== count($input->add)) {
                    throw ValidationException::withMessages([
                        'add' => 'Une ou plusieurs permissions sont inconnues ou hors du périmètre de ce rôle.',
                    ]);
                }

                $role->permissions()->syncWithoutDetaching(
                    array_fill_keys($addIds, ['granted_at' => now()]),
                );
                $added = $input->add;
            }

            $removed = [];
            if ($input->remove !== []) {
                $removeIds = Permission::query()
                    ->whereIn('slug', $input->remove)
                    ->where('scope', $input->scope->value)
                    ->pluck('id')
                    ->all();

                if (count($removeIds) !== count($input->remove)) {
                    throw ValidationException::withMessages([
                        'remove' => 'Une ou plusieurs permissions sont inconnues ou hors du périmètre de ce rôle.',
                    ]);
                }

                $role->permissions()->detach($removeIds);
                $removed = $input->remove;
            }

            $this->emit(new RolePermissionsUpdated(
                role: $role->fresh(),
                added: $added,
                removed: $removed,
                actor_id: $input->actor_id,
            ));

            return $role->fresh()->load('permissions');
        });
    }

    /**
     * Un rôle **personnalisé uniquement** (`is_custom = true`), du
     * périmètre et du propriétaire de l'appelant. Les rôles
     * catalogue ne sont jamais trouvés ici — ils ne se modifient
     * pas directement (créer une copie personnalisée à la place).
     */
    private function findRole(RoleScope $scope, string $roleId, ?string $ownerId): ?Role
    {
        $query = Role::query()
            ->where('id', $roleId)
            ->where('scope', $scope->value)
            ->where('is_custom', true);

        return match ($scope) {
            RoleScope::GROUP => $query->where('owner_group_id', $ownerId)->first(),
            RoleScope::ESTABLISHMENT => $query->where('owner_establishment_id', $ownerId)->first(),
            RoleScope::PLATFORM => $query->whereNull('owner_group_id')->whereNull('owner_establishment_id')->first(),
        };
    }
}
