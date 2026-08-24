<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Events\CustomRoleDeleted;
use App\Domain\Identity\Events\RoleRevoked;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Identity\Services\PermissionChecker;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * ADR-0032 + ADR-0037 — Supprime un rôle personnalisé, aux trois
 * périmètres.
 *
 * Refuse de supprimer un rôle catalogue (is_custom = false).
 * Révoque d'abord les user_roles qui pointent dessus (soft-revoke
 * append-only), puis détache les permissions, puis supprime.
 *
 * Le périmètre d'appartenance (groupe, établissement, ou plateforme
 * si les deux sont NULL) est lu directement sur `$role` — jamais
 * reçu en paramètre séparé. Un précédent défaut faisait passer un
 * `$establishmentId` toujours filtré sur la colonne
 * `establishment_id`, y compris pour un rôle **groupe** : la
 * révocation des `user_roles` ne trouvait alors jamais rien
 * (mauvaise colonne), laissant des rattachements actifs pointer
 * vers un rôle groupe supprimé.
 */
final class DeleteCustomRoleAction extends BaseAction
{
    public function __construct(
        private readonly PermissionChecker $checker,
    ) {}

    public function execute(Role $role, string $actorId): void
    {
        $this->transaction(function () use ($role, $actorId): void {
            if (! $role->is_custom) {
                throw ValidationException::withMessages([
                    'id' => 'Un rôle catalogue ne peut pas être supprimé.',
                ]);
            }

            // Révoque les user_roles, filtrés sur la colonne qui
            // correspond réellement au périmètre de CE rôle.
            $query = UserRole::query()
                ->where('role_id', $role->id)
                ->whereNull('revoked_at');
            $query = match (true) {
                $role->owner_group_id !== null => $query->where('group_id', $role->owner_group_id),
                $role->owner_establishment_id !== null => $query->where('establishment_id', $role->owner_establishment_id),
                default => $query->whereNull('group_id')->whereNull('establishment_id'),
            };
            $userRoles = $query->get();
            $perimeterId = $role->owner_group_id ?? $role->owner_establishment_id;

            foreach ($userRoles as $userRole) {
                $userRole->update([
                    'revoked_at' => Carbon::now(),
                    'revoked_by' => $actorId,
                    'revoked_reason' => 'Rôle supprimé.',
                ]);
                // M4-É15 : sans cette invalidation, un porteur du rôle
                // supprimé garde ses anciennes permissions effectives
                // jusqu'à 60s (TTL du cache PermissionChecker).
                $this->checker->invalidate(User::query()->find($userRole->user_id), $perimeterId);
                $this->emit(new RoleRevoked(
                    userRole: $userRole->fresh(),
                    actorId: $actorId,
                ));
            }

            $role->permissions()->detach();
            $roleId = $role->id;
            $roleSlug = $role->slug;
            $ownerId = $role->owner_group_id ?? $role->owner_establishment_id;
            $role->delete();

            $this->emit(new CustomRoleDeleted(
                role_id: $roleId,
                role_slug: $roleSlug,
                owner_id: $ownerId,
                actor_id: $actorId,
            ));
        });
    }
}
