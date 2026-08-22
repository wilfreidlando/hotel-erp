<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Reservation\Actions\Inputs\QuoteRequestInput;
use App\Domain\Reservation\Events\ReservationConfirmed;
use App\Domain\Reservation\Exceptions\ReservationInvalidTransitionException;
use App\Domain\Reservation\Exceptions\ReservationPriceDriftException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Support\BaseAction;

/**
 * Module 9 — Confirm a reservation.
 *
 * Allowed source states: DRAFT (front-desk created), PENDING (channel
 * callback received). Target state: CONFIRMED. The room is NOT yet
 * physically assigned here — that happens at check-in.
 *
 * Sprint B2 — HOTFIX-CHECKLIST.md#c2. Re-validates the price at
 * confirm time and refuses to confirm if the price has drifted beyond
 * the configured tolerance (default 5 %). The operator must re-quote
 * and re-confirm — silent confirm on a stale price would corrupt
 * the accounting ledger.
 */
final class ConfirmReservationAction extends BaseAction
{
    /**
     * Default tolerance for price drift (in percentage points). A
     * confirmed reservation whose current price differs from the
     * persisted total_amount by more than this percentage is rejected.
     */
    public const DEFAULT_PRICE_DRIFT_TOLERANCE_PCT = 5.0;

    public function __construct(
        private readonly QuoteReservationAction $quote,
    ) {}

    public function execute(Reservation $reservation, string $actorId): Reservation
    {
        return $this->transaction(function () use ($reservation, $actorId): Reservation {
            $current = $reservation->statusEnum();
            $target = ReservationStatus::CONFIRMED;

            if (! $current->canTransitionTo($target)) {
                throw new ReservationInvalidTransitionException($current, $target);
            }

            // Sprint B2 — re-quote and compare. If the new price
            // drifted beyond the tolerance, refuse the confirmation.
            // Chantier 5, Lot 7 — sans `rate_plan_id` (devis libre),
            // il n'y a aucun prix de référence à faire dériver ; même
            // logique que la création (`CreateReservationAction`).
            if ($reservation->rate_plan_id !== null) {
                $currentQuote = $this->quote->execute(new QuoteRequestInput(
                    rate_plan_id: $reservation->rate_plan_id,
                    room_category_id: $reservation->room_category_id,
                    check_in_date: \Carbon\CarbonImmutable::instance($reservation->check_in_date),
                    check_out_date: \Carbon\CarbonImmutable::instance($reservation->check_out_date),
                    adults: $reservation->adults,
                    children: $reservation->children,
                ));
                $currentTotalCents = (int) round(((float) $currentQuote['grand_total']) * 100);
                // Chantier 2 (22 août 2026) — `total_amount` est un
                // decimal(12,2) qui stocke le montant en unité majeure
                // directement (voir PersistReservationPricingAction) ;
                // cette ligne le traitait à tort comme déjà en
                // centimes, ce qui aurait fait échouer la confirmation
                // de quasiment toute réservation tarifée une fois le
                // bug d'écriture corrigé (dérive apparente de ~99%).
                $storedTotalCents = (int) round(((float) $reservation->total_amount) * 100);
                $tolerance = (int) ($storedTotalCents * (self::DEFAULT_PRICE_DRIFT_TOLERANCE_PCT / 100));
                if (abs($currentTotalCents - $storedTotalCents) > $tolerance) {
                    throw ReservationPriceDriftException::forReservation(
                        $reservation->id,
                        $storedTotalCents,
                        $currentTotalCents,
                    );
                }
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
