<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Policies;

use App\Domain\Establishment\Models\Terminal;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

final class TerminalPolicy
{
    use HandlesAuthorization;

    private const MUTATING_ROLES = ['admin', 'manager', 'director'];

    public function viewAny(User $user): bool
    {
        return $user !== null;
    }

    public function view(User $user, Terminal $terminal): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return UserEstablishment::query()
            ->where('user_id', $user->id)
            ->where('establishment_id', $terminal->establishment_id)
            ->whereNull('left_at')
            ->exists();
    }

    public function create(User $user): bool
    {
        return $user !== null;
    }

    public function update(User $user, Terminal $terminal): bool
    {
        return $this->isAdmin($user, $terminal->establishment_id);
    }

    public function delete(User $user, Terminal $terminal): bool
    {
        return $this->isAdmin($user, $terminal->establishment_id);
    }

    public function revoke(User $user, Terminal $terminal): bool
    {
        return $this->isAdmin($user, $terminal->establishment_id);
    }

    private function isAdmin(User $user, string $establishmentId): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return UserEstablishment::query()
            ->where('user_id', $user->id)
            ->where('establishment_id', $establishmentId)
            ->whereNull('left_at')
            ->whereIn('role', self::MUTATING_ROLES)
            ->exists();
    }
}
