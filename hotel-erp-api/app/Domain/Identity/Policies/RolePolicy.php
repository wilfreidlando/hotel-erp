<?php

declare(strict_types=1);

namespace App\Domain\Identity\Policies;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization rules for Role catalogue operations (Module 4).
 *
 *   - The role catalogue is a global, read-mostly asset. Any
 *     authenticated user can list / view roles.
 *   - Only platform admins can create, update, or delete roles.
 */
final class RolePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user !== null;
    }

    public function view(User $user, Role $role): bool
    {
        return $user !== null;
    }

    public function create(User $user): bool
    {
        return $user->isPlatformAdmin();
    }

    public function update(User $user, Role $role): bool
    {
        return $user->isPlatformAdmin();
    }

    public function delete(User $user, Role $role): bool
    {
        // System roles cannot be deleted.
        if ($role->is_system) {
            return false;
        }

        return $user->isPlatformAdmin();
    }
}
