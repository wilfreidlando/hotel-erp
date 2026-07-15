<?php

declare(strict_types=1);

namespace App\Domain\Identity\Policies;

use App\Domain\Identity\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization rules for User operations (Module 4).
 *
 *   - Platform admins (is_platform_admin=true) can do anything.
 *   - Super-admin / group-admin / establishment-admin / manager
 *     roles on the current establishment can list, view, update,
 *     delete, and reset passwords of any user that is a member of
 *     that establishment (or below).
 *   - A user can view and update their own profile.
 *   - Users cannot delete themselves.
 */
final class UserPolicy
{
    use HandlesAuthorization;

    /** Roles that can fully manage users on an establishment. */
    private const ADMIN_ROLES = [
        'super_admin',
        'group_admin',
        'establishment_admin',
        'manager',
    ];

    public function viewAny(User $user): bool
    {
        return $user !== null;
    }

    public function view(User $user, User $target): bool
    {
        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        if ($user->id === $target->id) {
            return true;
        }

        return $this->sharesAnyEstablishmentWithAdminRole($user, $target);
    }

    public function create(User $user): bool
    {
        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        return $this->hasAnyAdminRoleOnCurrentTenant($user);
    }

    public function update(User $user, User $target): bool
    {
        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        if ($user->id === $target->id) {
            // Self-service for the basic fields.
            return true;
        }

        return $this->sharesAnyEstablishmentWithAdminRole($user, $target);
    }

    public function delete(User $user, User $target): bool
    {
        if ($user->id === $target->id) {
            return false; // no self-delete
        }

        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        return $this->sharesAnyEstablishmentWithAdminRole($user, $target);
    }

    public function resetPassword(User $user, User $target): bool
    {
        return $this->update($user, $target);
    }

    public function assignRole(User $user, User $target): bool
    {
        return $this->update($user, $target);
    }

    private function isPlatformAdmin(User $user): bool
    {
        return $user->isPlatformAdmin();
    }

    private function hasAnyAdminRoleOnCurrentTenant(User $user): bool
    {
        return $user->userRoles()
            ->whereNull('revoked_at')
            ->whereHas('role', fn ($q) => $q->whereIn('slug', self::ADMIN_ROLES))
            ->exists();
    }

    private function sharesAnyEstablishmentWithAdminRole(User $actor, User $target): bool
    {
        $adminEstablishmentIds = $actor->userRoles()
            ->whereNull('revoked_at')
            ->whereHas('role', fn ($q) => $q->whereIn('slug', self::ADMIN_ROLES))
            ->pluck('establishment_id')
            ->all();

        if ($adminEstablishmentIds === []) {
            return false;
        }

        return $target->userRoles()
            ->whereIn('establishment_id', $adminEstablishmentIds)
            ->exists();
    }
}
