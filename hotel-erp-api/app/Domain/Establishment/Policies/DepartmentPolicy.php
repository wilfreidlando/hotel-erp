<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Policies;

use App\Domain\Establishment\Models\Department;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

final class DepartmentPolicy
{
    use HandlesAuthorization;

    private const MUTATING_ROLES = ['admin', 'manager', 'director'];

    public function viewAny(User $user): bool
    {
        return $user !== null;
    }

    public function view(User $user, Department $department): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return UserEstablishment::query()
            ->where('user_id', $user->id)
            ->where('establishment_id', $department->establishment_id)
            ->whereNull('left_at')
            ->exists();
    }

    public function create(User $user): bool
    {
        return $user !== null;
    }

    public function update(User $user, Department $department): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return UserEstablishment::query()
            ->where('user_id', $user->id)
            ->where('establishment_id', $department->establishment_id)
            ->whereNull('left_at')
            ->whereIn('role', self::MUTATING_ROLES)
            ->exists();
    }

    public function delete(User $user, Department $department): bool
    {
        return $this->update($user, $department);
    }
}
