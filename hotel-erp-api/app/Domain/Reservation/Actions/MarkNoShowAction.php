<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Reservation\Events\ReservationNoShowMarked;
use App\Domain\Reservation\Exceptions\ReservationInvalidTransitionException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Support\BaseAction;

/**
 * Module 9 — Mark a reservation as no-show.
 *
 * Allowed from CONFIRMED, GUARANTEED or CHECKED_IN (very late no-show
 * where the guest arrived long enough to be checked in and then
 * left). The room is released back to inventory, and — per
 * NoShowPolicy — a one-night penalty is posted on the folio.
 *
 * Folio integration is intentionally NOT done here (Module 14 not yet
 * built). The {@see ReservationNoShowMarked} event is the seam; a
 * downstream listener will eventually create the folio line. For now
 * we record the no-show state and update the lines.
 */
final class MarkNoShowAction extends BaseAction
{
    public function execute(
        Reservation $reservation,
        string $actorId,
        ?string $reason = null,
    ): Reservation {
        return $this->transaction(function () use ($reservation, $actorId, $reason): Reservation {
            $current = $reservation->statusEnum();
            $target = ReservationStatus::NO_SHOW;

            if (! $current->canTransitionTo($target)) {
                throw new ReservationInvalidTransitionException($current, $target);
            }

            $reservation->update([
                'status' => $target,
                'cancellation_reason' => $reason ?? 'NO_SHOW',
                'cancelled_at' => now(),
                'cancelled_by_user_id' => $actorId,
            ]);

            $reservation->lines()
                ->whereNotIn('status', ['DEPARTED', 'CANCELLED', 'NO_SHOW'])
                ->update(['status' => 'NO_SHOW']);

            $fresh = $reservation->fresh('lines');

            $this->emit(new ReservationNoShowMarked(
                reservation: $fresh,
                actorId: $actorId,
                reason: $reason,
            ));

            return $fresh;
        });
    }
}
