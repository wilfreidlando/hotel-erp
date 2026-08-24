<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\UpdateRolePermissionsInput;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Identity\Services\PermissionChecker;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * ADR-0059 / D-076 — Un rôle catalogue devient éditable par copie
 * transparente à la première édition, sauf le rôle admin de chaque
 * portail (protégé, jamais forkable — il détient déjà tout le
 * catalogue de permissions du périmètre).
 *
 * Résout l'ID de rôle réellement modifiable pour cet appel :
 *   - un rôle déjà personnalisé (custom explicite ou fork existant)
 *     est retourné tel quel ;
 *   - un rôle catalogue protégé est rejeté (même message qu'avant
 *     D-076 — comportement inchangé pour l'admin de chaque portail) ;
 *   - un rôle catalogue non protégé déclenche la création (ou la
 *     réutilisation) d'un fork pour le propriétaire courant : les
 *     permissions du catalogue sont clonées, puis les rattachements
 *     actifs (`user_roles`) du propriétaire sont rebasculés vers le
 *     fork dans la même transaction — sans quoi les porteurs actuels
 *     du rôle catalogue ne verraient jamais l'effet de la modification.
 *
 * Délègue ensuite l'application du delta add/remove à
 * `UpdateRolePermissionsAction`, seule responsable de la composition
 * de permissions sur un rôle personnalisé.
 */
final class ForkOrEditSystemRoleAction extends BaseAction
{
    public function __construct(
        private readonly UpdateRolePermissionsAction $updatePermissions,
        private readonly PermissionChecker $checker,
    ) {}

    public function execute(UpdateRolePermissionsInput $input): Role
    {
        return $this->transaction(function () use ($input): Role {
            $targetRoleId = $this->resolveEditableRoleId($input);

            return $this->updatePermissions->execute(new UpdateRolePermissionsInput(
                role_id: $targetRoleId,
                scope: $input->scope,
                owner_id: $input->owner_id,
                add: $input->add,
                remove: $input->remove,
                actor_id: $input->actor_id,
            ));
        });
    }

    private function resolveEditableRoleId(UpdateRolePermissionsInput $input): string
    {
        $role = Role::query()
            ->where('id', $input->role_id)
            ->where('scope', $input->scope->value)
            ->first();

        if ($role === null) {
            throw ValidationException::withMessages([
                'id' => 'Rôle introuvable dans ce périmètre, ou rôle catalogue (non modifiable directement).',
            ]);
        }

        if ($role->isCustom()) {
            // Déjà personnalisé (custom explicite ou fork existant) —
            // le rattachement au propriétaire est revérifié par
            // UpdateRolePermissionsAction::findRole().
            return $role->id;
        }

        if ($role->isProtected()) {
            throw ValidationException::withMessages([
                'id' => 'Rôle introuvable dans ce périmètre, ou rôle catalogue (non modifiable directement).',
            ]);
        }

        return $this->resolveOrCreateFork($role, $input)->id;
    }

    private function resolveOrCreateFork(Role $catalogRole, UpdateRolePermissionsInput $input): Role
    {
        $ownerColumn = match ($input->scope) {
            RoleScope::GROUP => 'owner_group_id',
            RoleScope::ESTABLISHMENT => 'owner_establishment_id',
            RoleScope::PLATFORM => null,
        };

        $forkQuery = Role::query()
            ->where('forked_from_role_id', $catalogRole->id)
            ->where('scope', $input->scope->value);
        $forkQuery = $ownerColumn !== null
            ? $forkQuery->where($ownerColumn, $input->owner_id)
            : $forkQuery->whereNull('owner_group_id')->whereNull('owner_establishment_id');

        $fork = $forkQuery->first();
        if ($fork !== null) {
            return $fork;
        }

        $fork = Role::create([
            'slug' => $this->generateForkSlug($catalogRole->slug, $input->owner_id ?? 'platform'),
            'scope' => $catalogRole->scope,
            'name' => $catalogRole->name,
            'description' => $catalogRole->description,
            'is_system' => false,
            'is_custom' => true,
            'owner_group_id' => $input->scope === RoleScope::GROUP ? $input->owner_id : null,
            'owner_establishment_id' => $input->scope === RoleScope::ESTABLISHMENT ? $input->owner_id : null,
            'priority' => $catalogRole->priority,
            'forked_from_role_id' => $catalogRole->id,
        ]);

        $catalogPermissionIds = $catalogRole->permissions()->pluck('permissions.id')->all();
        if ($catalogPermissionIds !== []) {
            $fork->permissions()->sync(array_fill_keys($catalogPermissionIds, ['granted_at' => now()]));
        }

        $this->reassignActiveHolders($catalogRole, $fork, $input);

        return $fork;
    }

    /**
     * Rebascule les rattachements actifs du propriétaire courant vers
     * le fork, en préservant `granted_at`/`granted_by` (mise à jour
     * en place, pas révocation + recréation), puis invalide le cache
     * de permissions effectives pour chaque porteur affecté.
     */
    private function reassignActiveHolders(Role $catalogRole, Role $fork, UpdateRolePermissionsInput $input): void
    {
        $holdersQuery = UserRole::query()
            ->where('role_id', $catalogRole->id)
            ->whereNull('revoked_at');
        $holdersQuery = match ($input->scope) {
            RoleScope::GROUP => $holdersQuery->where('group_id', $input->owner_id),
            RoleScope::ESTABLISHMENT => $holdersQuery->where('establishment_id', $input->owner_id),
            RoleScope::PLATFORM => $holdersQuery,
        };
        $holderUserIds = $holdersQuery->pluck('user_id')->unique()->all();

        if ($holderUserIds === []) {
            return;
        }

        $updateQuery = UserRole::query()
            ->where('role_id', $catalogRole->id)
            ->whereNull('revoked_at');
        $updateQuery = match ($input->scope) {
            RoleScope::GROUP => $updateQuery->where('group_id', $input->owner_id),
            RoleScope::ESTABLISHMENT => $updateQuery->where('establishment_id', $input->owner_id),
            RoleScope::PLATFORM => $updateQuery,
        };
        $updateQuery->update(['role_id' => $fork->id]);

        foreach ($holderUserIds as $userId) {
            $user = User::query()->find($userId);
            if ($user !== null) {
                $this->checker->invalidate($user, $input->owner_id);
            }
        }
    }

    private function generateForkSlug(string $catalogSlug, string $ownerId): string
    {
        return sprintf('%s_fork_%s_%s', $catalogSlug, substr($ownerId, 0, 8), Str::random(4));
    }
}
