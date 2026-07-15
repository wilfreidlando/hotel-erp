<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Reservation\Events\ReservationCancelled;
use App\Domain\Reservation\Exceptions\ReservationInvalidTransitionException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Support\BaseAction;

/**
 * Module 9 — Cancel a reservation.
 *
 * Cancellable from any non-terminal state (the state machine allows
 * → CANCELLED from DRAFT, PENDING, CONFIRMED, GUARANTEED,
 * CHECKED_IN — though "cancel from CHECKED_IN" is rare and may
 * require a manager override in practice).
 *
 * Side effect: marks all open lines CANCELLED. The room assignment
 * rollback is the responsibility of a listener on {@see
 * ReservationCancelled} (Module 2 dependency).
 */
final class CancelReservationAction extends BaseAction
{
    public function execute(
        Reservation $reservation,
        string $actorId,
        ?string $reason = null,
    ): Reservation {
        return $this->transaction(function () use ($reservation, $actorId, $reason): Reservation {
            $current = $reservation->statusEnum();
            $target = ReservationStatus::CANCELLED;

            if (! $current->canTransitionTo($target)) {
                throw new ReservationInvalidTransitionException($current, $target);
            }

            $reservation->update([
                'status' => $target,
                'cancelled_at' => now(),
                'cancelled_by_user_id' => $actorId,
                'cancellation_reason' => $reason,
            ]);

            // Roll up the lines: any non-terminal line becomes CANCELLED.
            $reservation->lines()
                ->whereNotIn('status', ['DEPARTED', 'CANCELLED', 'NO_SHOW'])
                ->update(['status' => 'CANCELLED']);

            $fresh = $reservation->fresh('lines');

            $this->emit(new ReservationCancelled(
                reservation: $fresh,
                actorId: $actorId,
                reason: $reason,
            ));

            return $fresh;
        });
    }
}
