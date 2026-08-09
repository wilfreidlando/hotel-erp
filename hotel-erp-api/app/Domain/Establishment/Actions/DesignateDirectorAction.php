<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Actions\Inputs\DesignateDirectorInput;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Support\BaseAction;

/**
 * Désigne un utilisateur comme directeur d'un établissement du groupe.
 *
 * Règle G4 — D-020 : « Seul le responsable de groupe peut désigner
 * un directeur d'établissement, et lui seul. »
 *
 * La règle est défendue à deux niveaux :
 *  1. La route impose `require.permission:group.establishment.
 *     designate_director` (cf. ADR-0032).
 *  2. L'action vérifie que l'établissement ciblé **appartient** au
 *     groupe courant (X-Group-Id / current_group_id) — sans quoi
 *     un attaquant ayant un rattachement groupe pourrait viser
 *     l'établissement d'un autre groupe.
 *
 * Idempotence : si un rôle `director` existe déjà sur le pivot
 * `(user, establishment)`, il est réactivé (`revoked_at = null`) au
 * lieu d'être recréé. La règle G3 (auto-révocation interdite) est
 * portée par l'écran qui appelle — pas par cette action.
 */
final class DesignateDirectorAction extends BaseAction
{
    public function execute(DesignateDirectorInput $input): UserRole
    {
        return $this->transaction(function () use ($input): UserRole {
            $establishment = Establishment::query()
                ->where('id', $input->establishment_id)
                ->where('group_id', $input->group_id)
                ->firstOrFail();

            $user = User::query()
                ->where('email', $input->email)
                ->firstOrFail();

            $role = Role::query()
                ->where('slug', 'director')
                ->firstOrFail();

            $pivot = UserRole::query()
                ->where('user_id', $user->id)
                ->where('role_id', $role->id)
                ->where('establishment_id', $establishment->id)
                ->first();

            if ($pivot !== null) {
                $pivot->update([
                    'revoked_at' => null,
                    'revoked_by' => null,
                    'granted_at' => now(),
                    'granted_by' => $input->actor_id,
                ]);

                return $pivot->fresh();
            }

            return UserRole::create([
                'user_id' => $user->id,
                'role_id' => $role->id,
                'establishment_id' => $establishment->id,
                'granted_at' => now(),
                'granted_by' => $input->actor_id,
            ]);
        });
    }
}
