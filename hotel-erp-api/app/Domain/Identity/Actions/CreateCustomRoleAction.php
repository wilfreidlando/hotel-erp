<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\CreateCustomRoleInput;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Events\CustomRoleCreated;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * ADR-0032 — Crée un rôle custom au périmètre établissement.
 *
 * Invariants respectés :
 *   - Le slug est auto-généré (pas besoin d'être dans l'enum).
 *   - Le rôle hérite des permissions d'un rôle catalogue existant
 *     si `base_on_slug` est fourni (modèle : on copie).
 *   - Les retraits initiaux sont appliqués si fournis.
 *   - La limite max de 50 rôles custom par établissement est imposée.
 *   - Le rôle est marqué `is_custom = true`, scopé à l'établissement
 *     via `owner_establishment_id`.
 */
final class CreateCustomRoleAction extends BaseAction
{
    public const MAX_CUSTOM_ROLES_PER_ESTABLISHMENT = 50;

    public function execute(CreateCustomRoleInput $input): Role
    {
        return $this->transaction(function () use ($input): Role {
            // Détermine le scope : établissement ou groupe.
            $isGroup = $input->owner_group_id !== null;
            $scope = $isGroup ? RoleScope::GROUP : RoleScope::ESTABLISHMENT;
            $ownerColumn = $isGroup ? 'owner_group_id' : 'owner_establishment_id';
            $ownerId = $isGroup ? $input->owner_group_id : $input->owner_establishment_id;

            if ($ownerId === null) {
                throw ValidationException::withMessages([
                    'owner' => 'Aucun périmètre (groupe ou établissement) défini.',
                ]);
            }

            $existing = Role::query()
                ->where('scope', $scope->value)
                ->where($ownerColumn, $ownerId)
                ->count();

            if ($existing >= self::MAX_CUSTOM_ROLES_PER_ESTABLISHMENT) {
                throw ValidationException::withMessages([
                    'name' => sprintf(
                        'Limite atteinte : maximum %d rôles custom par périmètre.',
                        self::MAX_CUSTOM_ROLES_PER_ESTABLISHMENT,
                    ),
                ]);
            }

            $role = Role::create([
                'slug' => $this->generateSlug($input->name, $ownerId),
                'scope' => $scope->value,
                'name' => $input->name,
                'description' => $input->description,
                'is_custom' => true,
                'is_system' => false,
                'owner_establishment_id' => $isGroup ? null : $ownerId,
                'owner_group_id' => $isGroup ? $ownerId : null,
                'priority' => $input->priority ?? 30,
            ]);

            // Héritage des permissions d'un rôle catalogue existant.
            if ($input->base_on_slug !== null) {
                $baseRole = Role::query()
                    ->where('slug', $input->base_on_slug)
                    ->where('scope', $scope->value)
                    ->where('is_custom', false)
                    ->whereNull($ownerColumn)
                    ->first();
                if ($baseRole === null) {
                    throw ValidationException::withMessages([
                        'base_on_slug' => 'Rôle catalogue de base introuvable.',
                    ]);
                }
                $permissionIds = $baseRole->permissions()->pluck('permissions.id')->all();
                if ($permissionIds !== []) {
                    $role->permissions()->attach($permissionIds, ['granted_at' => now()]);
                }
            }

            // Retraits initiaux (D-021 §3).
            if ($input->remove_permissions !== []) {
                $permissionIds = Permission::query()
                    ->whereIn('slug', $input->remove_permissions)
                    ->where('scope', $scope->value)
                    ->pluck('id')
                    ->all();
                if ($permissionIds !== []) {
                    $role->permissions()->detach($permissionIds);
                }
            }

            $this->emit(new CustomRoleCreated(
                role: $role->fresh(),
                actor_id: $input->actor_id,
            ));

            return $role->fresh();
        });
    }

    private function generateSlug(string $name, string $establishmentId): string
    {
        $base = Str::slug(Str::limit($name, 32, ''));
        $slug = $base !== '' ? $base : 'role';
        // Suffixe unique pour éviter les collisions entre établissements.
        return sprintf('%s_%s_%s', $slug, substr($establishmentId, 0, 8), Str::random(4));
    }
}
