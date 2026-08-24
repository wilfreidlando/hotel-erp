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
 * ADR-0032 + ADR-0037 — Crée un rôle personnalisé, aux trois
 * périmètres (plateforme, groupe, établissement).
 *
 * Invariants respectés :
 *   - Le slug est auto-généré (pas besoin d'être dans l'enum).
 *   - Le périmètre est déduit du couple (owner_group_id,
 *     owner_establishment_id) : groupe si le premier est renseigné,
 *     établissement si le second l'est, **plateforme si aucun des
 *     deux** — la plateforme est un périmètre global, sans owner.
 *   - Le rôle hérite des permissions d'un rôle catalogue existant
 *     si `base_on_slug` est fourni (modèle : on copie).
 *   - Composition libre à la création (D-046) : `add_permissions`
 *     ET `remove_permissions` sont appliqués, chacun validé contre
 *     le catalogue du périmètre cible — jamais de permission d'un
 *     autre périmètre.
 *   - La limite max de rôles personnalisés par périmètre est imposée.
 *   - Le rôle est marqué `is_custom = true`, `is_system = false`.
 */
final class CreateCustomRoleAction extends BaseAction
{
    public const MAX_CUSTOM_ROLES_PER_SCOPE = 50;

    public function execute(CreateCustomRoleInput $input): Role
    {
        return $this->transaction(function () use ($input): Role {
            $scope = match (true) {
                $input->owner_group_id !== null => RoleScope::GROUP,
                $input->owner_establishment_id !== null => RoleScope::ESTABLISHMENT,
                default => RoleScope::PLATFORM,
            };
            $ownerColumn = match ($scope) {
                RoleScope::GROUP => 'owner_group_id',
                RoleScope::ESTABLISHMENT => 'owner_establishment_id',
                RoleScope::PLATFORM => null,
            };
            $ownerId = match ($scope) {
                RoleScope::GROUP => $input->owner_group_id,
                RoleScope::ESTABLISHMENT => $input->owner_establishment_id,
                RoleScope::PLATFORM => null,
            };

            $existingQuery = Role::query()
                ->where('scope', $scope->value)
                ->where('is_custom', true);
            $existingQuery = $ownerColumn !== null
                ? $existingQuery->where($ownerColumn, $ownerId)
                : $existingQuery->whereNull('owner_group_id')->whereNull('owner_establishment_id');

            if ($existingQuery->count() >= self::MAX_CUSTOM_ROLES_PER_SCOPE) {
                throw ValidationException::withMessages([
                    'name' => sprintf(
                        'Limite atteinte : maximum %d rôles personnalisés par périmètre.',
                        self::MAX_CUSTOM_ROLES_PER_SCOPE,
                    ),
                ]);
            }

            $role = Role::create([
                'slug' => $this->generateSlug($input->name, $ownerId ?? 'platform'),
                'scope' => $scope->value,
                'name' => $input->name,
                'description' => $input->description,
                'is_custom' => true,
                'is_system' => false,
                'owner_establishment_id' => $scope === RoleScope::ESTABLISHMENT ? $ownerId : null,
                'owner_group_id' => $scope === RoleScope::GROUP ? $ownerId : null,
                'priority' => $input->priority ?? 30,
            ]);

            // Héritage des permissions d'un rôle catalogue existant.
            if ($input->base_on_slug !== null) {
                $baseRoleQuery = Role::query()
                    ->where('slug', $input->base_on_slug)
                    ->where('scope', $scope->value)
                    ->where('is_custom', false);
                $baseRoleQuery = $ownerColumn !== null
                    ? $baseRoleQuery->whereNull($ownerColumn)
                    : $baseRoleQuery->whereNull('owner_group_id')->whereNull('owner_establishment_id');
                $baseRole = $baseRoleQuery->first();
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

            // Composition libre à la création (D-046) — ajout, puis
            // retrait, chacun contraint au périmètre du rôle : un
            // rôle plateforme ne peut jamais recevoir une permission
            // group.* ou establishment.*, et réciproquement.
            //
            // Chantier 26 : `add_permissions`/`remove_permissions` sont
            // des IDs de permission (UUID), alignés sur le même contrat
            // que `UpdateRolePermissionsAction` (même bug corrigé au
            // même endroit : un filtre `whereIn('slug', ...)` ne matche
            // jamais un UUID).
            if ($input->add_permissions !== []) {
                $permissionIds = Permission::query()
                    ->whereIn('id', $input->add_permissions)
                    ->where('scope', $scope->value)
                    ->pluck('id')
                    ->all();
                if (count($permissionIds) !== count($input->add_permissions)) {
                    throw ValidationException::withMessages([
                        'add_permissions' => 'Une ou plusieurs permissions sont inconnues ou hors du périmètre de ce rôle.',
                    ]);
                }
                if ($permissionIds !== []) {
                    $role->permissions()->syncWithoutDetaching(
                        array_fill_keys($permissionIds, ['granted_at' => now()]),
                    );
                }
            }

            if ($input->remove_permissions !== []) {
                $permissionIds = Permission::query()
                    ->whereIn('id', $input->remove_permissions)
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

    private function generateSlug(string $name, string $ownerId): string
    {
        $base = Str::slug(Str::limit($name, 32, ''));
        $slug = $base !== '' ? $base : 'role';
        // Suffixe unique pour éviter les collisions entre périmètres.
        return sprintf('%s_%s_%s', $slug, substr($ownerId, 0, 8), Str::random(4));
    }
}
