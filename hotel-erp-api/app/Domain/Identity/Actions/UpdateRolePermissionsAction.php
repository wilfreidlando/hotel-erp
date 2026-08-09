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
 * ADR-0032 — Retire des permissions d'un rôle (D-021 §3).
 *
 * N'EST JAMAIS utilisé pour ajouter des permissions — le client ne
 * peut qu'affiner par retrait (règle A6, D-021).
 *
 * Valide que :
 *   - Le rôle existe et est dans le périmètre du caller.
 *   - Toutes les permissions existent et sont dans le scope du rôle.
 */
final class UpdateRolePermissionsAction extends BaseAction
{
    public function execute(UpdateRolePermissionsInput $input): Role
    {
        return $this->transaction(function () use ($input): Role {
            $role = $this->findRole($input->role_id, $input->owner_establishment_id);
            if ($role === null) {
                throw ValidationException::withMessages([
                    'id' => 'Rôle introuvable dans ce périmètre.',
                ]);
            }

            if ($input->remove === []) {
                throw ValidationException::withMessages([
                    'remove' => 'Aucun retrait à effectuer.',
                ]);
            }

            $permissionIds = Permission::query()
                ->whereIn('slug', $input->remove)
                ->where('scope', RoleScope::ESTABLISHMENT->value)
                ->pluck('id')
                ->all();

            if (count($permissionIds) !== count($input->remove)) {
                throw ValidationException::withMessages([
                    'remove' => 'Une ou plusieurs permissions sont inconnues ou hors scope.',
                ]);
            }

            $role->permissions()->detach($permissionIds);

            $this->emit(new RolePermissionsUpdated(
                role: $role->fresh(),
                added: [],
                removed: $input->remove,
                actor_id: $input->actor_id,
            ));

            return $role->fresh()->load('permissions');
        });
    }

    /**
     * Le rôle doit être soit catalogue établissement (is_custom = false),
     * soit custom de l'établissement courant.
     */
    private function findRole(string $roleId, string $establishmentId): ?Role
    {
        return Role::query()
            ->where('id', $roleId)
            ->where('scope', RoleScope::ESTABLISHMENT->value)
            ->where(function ($q) use ($establishmentId) {
                $q->where(function ($q2) {
                    $q2->where('is_custom', false)->whereNull('owner_establishment_id');
                })->orWhere('owner_establishment_id', $establishmentId);
            })
            ->first();
    }
}
