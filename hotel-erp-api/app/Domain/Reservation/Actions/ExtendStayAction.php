<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Reservation\Events\StayExtended;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Support\BaseAction;
use Carbon\CarbonImmutable;

/**
 * Module 9 — Extend a reservation's stay.
 *
 * Pushes the check_out_date forward by `additional_nights`. New total
 * nights and a new Lamport seq are recomputed. The corresponding
 * {@see ReservationLine} for the last day is updated to match.
 *
 * Pricing of the extension nights is recomputed lazily: the next
 * quote or folio consolidation re-evaluates the stay via
 * {@see \App\Domain\Rate\Actions\CalculateRateAction}. We do NOT
 * raise the price here to keep the API fast and the action single-
 * responsibility.
 */
final class ExtendStayAction extends BaseAction
{
    public function execute(
        Reservation $reservation,
        int $additionalNights,
        string $actorId,
    ): Reservation {
        if ($additionalNights < 1) {
            throw new \InvalidArgumentException('additional_nights must be >= 1.');
        }

        return $this->transaction(function () use ($reservation, $additionalNights, $actorId): Reservation {
            if ($reservation->statusEnum()->isTerminal()) {
                throw new \DomainException(
                    "Cannot extend a reservation in terminal state '{$reservation->status->value}'."
                );
            }

            $previous = $reservation->check_out_date->toDateString();
            $newCheckout = CarbonImmutable::parse($reservation->check_out_date)
                ->addDays($additionalNights);

            $reservation->update([
                'check_out_date' => $newCheckout,
                'nights' => $reservation->nights + $additionalNights,
            ]);

            // Extend the last (or only) line covering the new date.
            $lastLine = $reservation->lines()
                ->orderByDesc('check_out_date')
                ->first();

            if ($lastLine !== null) {
                $lastLine->update([
                    'check_out_date' => $newCheckout,
                    'nights' => $lastLine->nights + $additionalNights,
                ]);
            }

            $fresh = $reservation->fresh('lines');

            $this->emit(new StayExtended(
                reservation: $fresh,
                previousCheckOutDate: $previous,
                newCheckOutDate: $newCheckout->toDateString(),
                additionalNights: $additionalNights,
                actorId: $actorId,
            ));

            return $fresh;
        });
    }
}
