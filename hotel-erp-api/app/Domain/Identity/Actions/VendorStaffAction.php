<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\InviteVendorStaffInput;
use App\Domain\Identity\Actions\Inputs\UpdateVendorStaffInput;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Events\UserCreated;
use App\Domain\Identity\Events\VendorStaffInvited;
use App\Domain\Identity\Events\VendorStaffRoleChanged;
use App\Domain\Identity\Events\VendorStaffRevoked;
use App\Domain\Identity\Exceptions\VendorStaffOperationException;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Vendor team management (Sprint 6B-2).
 *
 * Encapsulates the 3 operations a super_admin can perform on the
 * vendor team:
 *   1. `invite()` — create a new vendor user OR attach to an
 *      existing one (by email)
 *   2. `updateRole()` — change the vendor_role (and optionally
 *      name / locale)
 *   3. `revoke()` — strip the vendor privileges
 *      (`is_platform_admin = false`, `vendor_role = null`)
 *
 * All three emit a domain event so listeners can:
 *   - send the welcome / role-change / goodbye email
 *   - audit-log the action
 *   - notify the vendor's Slack channel
 */
final class VendorStaffAction extends BaseAction
{
    public function invite(InviteVendorStaffInput $input): User
    {
        return $this->transaction(function () use ($input): User {
            $role = $this->resolveRole($input->vendor_role, $input->custom_role_id);

            $existing = User::query()
                ->where('email', $input->email)
                ->whereNull('deleted_at')
                ->first();

            if ($existing !== null) {
                if ($existing->isPlatformAdmin()) {
                    throw new VendorStaffOperationException(
                        "L'utilisateur {$input->email} est déjà membre de l'équipe plateforme."
                    );
                }
                // Attach: promote the existing user.
                $existing->update([
                    'is_platform_admin' => true,
                    'vendor_role' => $input->vendor_role?->value,
                    'name' => $input->name,
                    'password' => Hash::make($input->password),
                    'locale' => $input->locale ?? $existing->locale,
                ]);
                $user = $existing;
            } else {
                $user = User::create([
                    'email' => $input->email,
                    'name' => $input->name,
                    'password' => Hash::make($input->password),
                    'locale' => $input->locale ?? 'fr',
                    'is_platform_admin' => true,
                    'vendor_role' => $input->vendor_role?->value,
                    'email_verified_at' => Carbon::now(),
                ]);

                $this->emit(new UserCreated(
                    user: $user,
                    origin: 'vendor_staff_invite',
                    actorId: $input->actor_id,
                ));
            }

            $this->syncPlatformUserRole($user, $role, $input->actor_id);

            $this->emit(new VendorStaffInvited(
                user: $user,
                role: $role,
                actorId: $input->actor_id,
            ));

            return $user;
        });
    }

    public function updateRole(UpdateVendorStaffInput $input): User
    {
        return $this->transaction(function () use ($input): User {
            $role = $this->resolveRole($input->vendor_role, $input->custom_role_id);

            $user = User::query()
                ->where('id', $input->user_id)
                ->whereNull('deleted_at')
                ->first();
            if ($user === null) {
                throw new VendorStaffOperationException(
                    "Membre de l'équipe introuvable."
                );
            }
            if (! $user->isPlatformAdmin()) {
                throw new VendorStaffOperationException(
                    "Cet utilisateur n'est pas membre de l'équipe plateforme."
                );
            }
            // Dernier super administrateur protégé (ADR-0037 §4.3) :
            // qu'il vise un rôle catalogue ou un rôle personnalisé, un
            // super_admin ne peut pas se retirer lui-même ce statut —
            // comparé par SLUG plutôt que par l'ancien enum figé, pour
            // rester correct une fois un rôle personnalisé possible
            // (SA-É13).
            if ($user->id === $input->actor_id && $role->slug !== VendorRole::SUPER_ADMIN->value) {
                throw new VendorStaffOperationException(
                    'Vous ne pouvez pas vous retirer vous-même le rôle super_admin.'
                );
            }

            $previousRole = $user->vendor_role;
            $payload = ['vendor_role' => $input->vendor_role?->value];
            if ($input->name !== null) {
                $payload['name'] = $input->name;
            }
            if ($input->locale !== null) {
                $payload['locale'] = $input->locale;
            }
            $user->update($payload);

            $this->syncPlatformUserRole($user->refresh(), $role, $input->actor_id);

            $this->emit(new VendorStaffRoleChanged(
                user: $user->refresh(),
                previousRole: $previousRole instanceof VendorRole ? $previousRole : null,
                newRole: $role,
                actorId: $input->actor_id,
            ));

            return $user->refresh();
        });
    }

    public function revoke(string $userId, string $actorId): void
    {
        $this->transaction(function () use ($userId, $actorId): void {
            $user = User::query()
                ->where('id', $userId)
                ->whereNull('deleted_at')
                ->first();
            if ($user === null) {
                throw new VendorStaffOperationException(
                    "Membre de l'équipe introuvable."
                );
            }
            if ($user->id === $actorId) {
                throw new VendorStaffOperationException(
                    'Vous ne pouvez pas vous retirer vous-même de l\'équipe plateforme.'
                );
            }
            if (! $user->isPlatformAdmin()) {
                throw new VendorStaffOperationException(
                    "Cet utilisateur n'est pas membre de l'équipe plateforme."
                );
            }

            $previousRole = $user->vendor_role;
            $user->update([
                'is_platform_admin' => false,
                'vendor_role' => null,
            ]);

            $this->syncPlatformUserRole($user->refresh(), null, $actorId);

            $this->emit(new VendorStaffRevoked(
                user: $user->refresh(),
                previousRole: $previousRole instanceof VendorRole ? $previousRole : null,
                actorId: $actorId,
            ));
        });
    }

    /**
     * Garde `user_roles` synchronisé avec `users.vendor_role`
     * (ADR-0037) — c'est désormais `user_roles` que
     * `PermissionChecker` interroge pour le périmètre plateforme
     * (`require.permission:platform.*`), plus `vendor_role` seul.
     *
     * Révoque l'éventuel rattachement plateforme actif précédent,
     * puis en crée un nouveau pointant vers `$role` (catalogue ou
     * personnalisé, SA-É13) si non NULL.
     */
    private function syncPlatformUserRole(User $user, ?Role $role, string $actorId): void
    {
        UserRole::query()
            ->where('user_id', $user->id)
            ->whereNull('group_id')
            ->whereNull('establishment_id')
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => Carbon::now(),
                'revoked_by' => $actorId,
                'revoked_reason' => 'Rôle plateforme réassigné.',
            ]);

        if ($role === null) {
            return;
        }

        UserRole::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'group_id' => null,
            'establishment_id' => null,
            'granted_by' => $actorId,
            'granted_at' => Carbon::now(),
        ]);
    }

    /**
     * SA-É13 — résout le rôle plateforme effectif à partir de l'un
     * des deux champs mutuellement exclusifs de l'input : le
     * catalogue (`$vendorRole`) ou un rôle personnalisé
     * (`$customRoleId`, déjà validé `scope=platform, is_custom=true`
     * par la Request — `findOrFail` ici est donc un filet, pas le
     * contrôle principal).
     */
    private function resolveRole(?VendorRole $vendorRole, ?string $customRoleId): Role
    {
        if ($customRoleId !== null) {
            return Role::query()
                ->where('id', $customRoleId)
                ->where('scope', RoleScope::PLATFORM->value)
                ->where('is_custom', true)
                ->firstOrFail();
        }

        return Role::query()
            ->where('slug', $vendorRole?->value)
            ->where('scope', RoleScope::PLATFORM->value)
            ->where('is_custom', false)
            ->firstOrFail();
    }
}
