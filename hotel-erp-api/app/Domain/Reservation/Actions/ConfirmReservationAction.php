<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Reservation\Events\ReservationConfirmed;
use App\Domain\Reservation\Exceptions\ReservationInvalidTransitionException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Support\BaseAction;

/**
 * Module 9 — Confirm a reservation.
 *
 * Allowed source states: DRAFT (front-desk created), PENDING (channel
 * callback received). Target state: CONFIRMED. The room is NOT yet
 * physically assigned here — that happens at check-in.
 */
final class ConfirmReservationAction extends BaseAction
{
    public function execute(Reservation $reservation, string $actorId): Reservation
    {
        return $this->transaction(function () use ($reservation, $actorId): Reservation {
            $current = $reservation->statusEnum();
            $target = ReservationStatus::CONFIRMED;

            if (! $current->canTransitionTo($target)) {
                throw new ReservationInvalidTransitionException($current, $target);
            }

            $reservation->update([
                'status' => $target,
                'confirmed_at' => now(),
                'confirmed_by_user_id' => $actorId,
            ]);

            $fresh = $reservation->fresh();

            $this->emit(new ReservationConfirmed(
                reservation: $fresh,
                actorId: $actorId,
            ));

            return $fresh;
        });
    }
}
