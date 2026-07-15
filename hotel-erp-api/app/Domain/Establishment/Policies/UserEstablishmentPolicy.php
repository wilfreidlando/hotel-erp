<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Policies;

use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

final class UserEstablishmentPolicy
{
    use HandlesAuthorization;

    private const MUTATING_ROLES = ['admin', 'manager', 'director'];

    public function viewAny(User $user): bool
    {
        return $user !== null;
    }

    public function view(User $user, UserEstablishment $membership): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return UserEstablishment::query()
            ->where('user_id', $user->id)
            ->where('establishment_id', $membership->establishment_id)
            ->whereNull('left_at')
            ->exists();
    }

    public function attach(User $user): bool
    {
        return $user !== null;
    }

    public function detach(User $user): bool
    {
        return $user !== null;
    }
}
