<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\GrantPermissionOverrideInput;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Events\PermissionOverrideGranted;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Identity\Models\UserRolePermissionOverride;
use App\Domain\Identity\Services\PermissionChecker;
use App\Domain\Identity\Models\User;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * ADR-0032 — Retire une permission du set effectif d'un user_role
 * (D-021 §3 — affinage par retrait).
 *
 * Refuse de procéder si :
 *   - Le rôle ne contient pas déjà cette permission (A6 — pas
 *     d'implicite, on ne peut que RETIRER).
 *   - L'utilisateur essaie de s'auto-attribuer (G3).
 *
 * Invalide le cache du PermissionChecker pour l'utilisateur ciblé.
 */
final class GrantPermissionOverrideAction extends BaseAction
{
    public function __construct(
        private readonly PermissionChecker $checker,
    ) {}

    public function execute(GrantPermissionOverrideInput $input): UserRolePermissionOverride
    {
        return $this->transaction(function () use ($input): UserRolePermissionOverride {
            // G3 — pas d'auto-attribution.
            if ($input->user_id === $input->actor_id) {
                throw ValidationException::withMessages([
                    'user_id' => 'Auto-override interdit (G3).',
                ]);
            }

            // Le user_role doit être dans le périmètre courant.
            $userRole = UserRole::query()
                ->where('id', $input->user_role_id)
                ->where('user_id', $input->user_id)
                ->where('establishment_id', $input->owner_establishment_id)
                ->whereNull('revoked_at')
                ->first();
            if ($userRole === null) {
                throw ValidationException::withMessages([
                    'user_role_id' => 'UserRole introuvable dans cet établissement.',
                ]);
            }

            $permission = Permission::query()
                ->where('slug', $input->permission_slug)
                ->where('scope', RoleScope::ESTABLISHMENT->value)
                ->first();
            if ($permission === null) {
                throw ValidationException::withMessages([
                    'permission_slug' => 'Permission inconnue ou hors scope.',
                ]);
            }

            // A6 — la permission doit déjà être dans le rôle, sinon
            // l'override servirait à AJOUTER une permission au-delà
            // du rôle. D-021 §3 l'interdit.
            $hasPermission = DB::table('role_permissions')
                ->where('role_id', $userRole->role_id)
                ->where('permission_id', $permission->id)
                ->exists();
            if (! $hasPermission) {
                throw ValidationException::withMessages([
                    'permission_slug' => "L'utilisateur n'a pas cette permission dans son rôle. "
                        . "L'override ne peut que RETIRER (D-021 §3, A6).",
                ]);
            }

            // Idempotent : si un override existe et est révoqué,
            // on le réactive.
            $override = UserRolePermissionOverride::query()
                ->where('user_role_id', $userRole->id)
                ->where('permission_id', $permission->id)
                ->first();

            if ($override === null) {
                $override = UserRolePermissionOverride::create([
                    'user_id' => $input->user_id,
                    'user_role_id' => $userRole->id,
                    'permission_id' => $permission->id,
                    'reason' => $input->reason,
                    'granted_by' => $input->actor_id,
                    'granted_at' => now(),
                ]);
            } else {
                $override->update([
                    'revoked_at' => null,
                    'revoked_by' => null,
                    'reason' => $input->reason,
                    'granted_by' => $input->actor_id,
                    'granted_at' => now(),
                ]);
            }

            $this->checker->invalidate(User::query()->find($input->user_id), $input->owner_establishment_id);

            $this->emit(new PermissionOverrideGranted(
                override: $override->fresh(),
                actor_id: $input->actor_id,
            ));

            return $override->fresh()->load('permission');
        });
    }
}
