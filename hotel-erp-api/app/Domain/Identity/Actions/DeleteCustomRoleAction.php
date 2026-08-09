<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Events\CustomRoleDeleted;
use App\Domain\Identity\Events\RoleRevoked;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * ADR-0032 — Supprime un rôle custom au périmètre établissement.
 *
 * Refuse de supprimer un rôle catalogue (is_custom = false).
 * Révoque d'abord les user_roles qui pointent dessus (soft-revoke
 * append-only), puis détache les permissions, puis supprime.
 */
final class DeleteCustomRoleAction extends BaseAction
{
    public function execute(Role $role, string $establishmentId, string $actorId): void
    {
        $this->transaction(function () use ($role, $establishmentId, $actorId): void {
            if (! $role->is_custom) {
                throw ValidationException::withMessages([
                    'id' => 'Un rôle catalogue ne peut pas être supprimé.',
                ]);
            }

            // Révoque les user_roles.
            $userRoles = UserRole::query()
                ->where('role_id', $role->id)
                ->where('establishment_id', $establishmentId)
                ->whereNull('revoked_at')
                ->get();

            foreach ($userRoles as $userRole) {
                $userRole->update([
                    'revoked_at' => Carbon::now(),
                    'revoked_by' => $actorId,
                    'revoked_reason' => 'Rôle supprimé.',
                ]);
                $this->emit(new RoleRevoked(
                    userRole: $userRole->fresh(),
                    actorId: $actorId,
                ));
            }

            $role->permissions()->detach();
            $roleSlug = $role->slug;
            $roleId = $role->id;
            $role->delete();

            $this->emit(new CustomRoleDeleted(
                role_id: $roleId,
                role_slug: $roleSlug,
                owner_establishment_id: $establishmentId,
                actor_id: $actorId,
            ));
        });
    }
}
