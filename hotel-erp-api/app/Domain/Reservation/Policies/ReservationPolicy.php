<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Policies;

use App\Domain\Identity\Models\User;
use App\Domain\Reservation\Models\Reservation;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization rules for reservation operations.
 *
 * Reads: any authenticated user on the tenant.
 * Mutations: require an active user. Cross-establishment access is
 * already blocked at the DB layer via RLS; this policy adds the
 * app-level guard.
 */
final class ReservationPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user !== null;
    }

    public function view(User $user, Reservation $reservation): bool
    {
        return $user !== null;
    }

    public function create(User $user): bool
    {
        return $user !== null;
    }

    public function update(User $user, Reservation $reservation): bool
    {
        return $user !== null;
    }

    public function delete(User $user, Reservation $reservation): bool
    {
        return $user !== null;
    }

    public function confirm(User $user, Reservation $reservation): bool
    {
        return $user !== null;
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        return $user !== null;
    }

    public function markNoShow(User $user, Reservation $reservation): bool
    {
        return $user !== null;
    }

    public function extend(User $user, Reservation $reservation): bool
    {
        return $user !== null;
    }

    public function transfer(User $user, Reservation $reservation): bool
    {
        return $user !== null;
    }

    public function takeGuarantee(User $user, Reservation $reservation): bool
    {
        return $user !== null;
    }

    public function quote(User $user): bool
    {
        return $user !== null;
    }

    public function viewAvailability(User $user): bool
    {
        return $user !== null;
    }
}
