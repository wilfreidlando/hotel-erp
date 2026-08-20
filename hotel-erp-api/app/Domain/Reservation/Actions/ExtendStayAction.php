<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Establishment\Support\NightCalculator;
use App\Domain\Establishment\Support\NightHoursResolver;
use App\Domain\Reservation\Actions\Inputs\QuoteRequestInput;
use App\Domain\Reservation\Events\StayExtended;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Support\BaseAction;
use Carbon\CarbonImmutable;

/**
 * Module 9 — Extend a reservation's stay.
 *
 * Sprint B2 — HOTFIX-CHECKLIST.md#c2.
 *
 * Pushes the check_out_date forward by `additional_nights`. New total
 * nights and a new Lamport seq are recomputed. The corresponding
 * {@see ReservationLine} for the last day is updated to match.
 *
 * **Pricing is now re-quoted on extension** (Sprint B2) so the
 * reservation's `total_amount` and the line's `line_total` reflect
 * the new nights. The caller does NOT need to re-quote themselves.
 */
final class ExtendStayAction extends BaseAction
{
    public function __construct(
        private readonly QuoteReservationAction $quote,
        private readonly PersistReservationPricingAction $persistPricing,
        private readonly NightHoursResolver $nightHours,
    ) {}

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

            $hours = $this->nightHours->resolve($reservation->establishment_id);
            $newNights = NightCalculator::count(
                checkInDate: CarbonImmutable::instance($reservation->check_in_date),
                checkOutDate: $newCheckout,
                checkInTime: $hours['check_in_time'],
                checkOutTime: $hours['check_out_time'],
            );

            $reservation->update([
                'check_out_date' => $newCheckout,
                'nights' => $newNights,
            ]);

            // Extend the last (or only) line covering the new date.
            $lastLine = $reservation->lines()
                ->orderByDesc('check_out_date')
                ->first();

            if ($lastLine !== null) {
                $lastLine->update([
                    'check_out_date' => $newCheckout,
                    'nights' => $newNights,
                ]);
            }

            // Sprint B2 — re-quote and persist the new price. The
            // rate engine sees the new dates and recomputes the
            // nightly breakdown (including any seasonal uplift on the
            // extension nights).
            // Chantier 5, Lot 7 — sans `rate_plan_id` (devis libre),
            // rien à rechiffrer ; même logique que la création.
            if ($reservation->rate_plan_id !== null) {
                $quote = $this->quote->execute(new QuoteRequestInput(
                    rate_plan_id: $reservation->rate_plan_id,
                    room_category_id: $reservation->room_category_id,
                    check_in_date: CarbonImmutable::instance($reservation->check_in_date),
                    check_out_date: $newCheckout,
                    adults: $reservation->adults,
                    children: $reservation->children,
                ));
                $this->persistPricing->apply($reservation->fresh(), $quote);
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
