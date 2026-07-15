<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Policies;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization rules for Establishment operations.
 */
final class EstablishmentPolicy
{
    use HandlesAuthorization;

    private const MUTATING_ROLES = ['admin', 'manager', 'director'];

    public function viewAny(User $user): bool
    {
        return $user !== null;
    }

    public function view(User $user, Establishment $establishment): bool
    {
        return $this->isMember($user, $establishment->id);
    }

    public function create(User $user): bool
    {
        return $user->isPlatformAdmin();
    }

    public function update(User $user, Establishment $establishment): bool
    {
        return $this->isAdmin($user, $establishment->id);
    }

    public function delete(User $user, Establishment $establishment): bool
    {
        return $this->isAdmin($user, $establishment->id);
    }

    public function manage(User $user, Establishment $establishment): bool
    {
        return $this->isAdmin($user, $establishment->id);
    }

    private function isMember(User $user, string $establishmentId): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return UserEstablishment::query()
            ->where('user_id', $user->id)
            ->where('establishment_id', $establishmentId)
            ->whereNull('left_at')
            ->exists();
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
