<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;

/**
 * Sprint B2 — Pricing persistence helper.
 *
 * Takes the output of {@see QuoteReservationAction} and applies it to
 * the reservation + its lines. Centralized so {@see CreateReservationAction},
 * {@see ExtendStayAction}, and (eventually) {@see ApplyEarlyDepartureAction}
 * all persist pricing the same way.
 *
 * All amounts are stored as decimal strings (no floats) — see
 * ADR-0005 / Vol.1 §Module 30.
 *
 * Chantier 2 (22 août 2026) — `total_amount`, `tax_amount` (Reservation)
 * and `nightly_rate`, `line_total` (ReservationLine) are `decimal(x,2)`
 * columns that store the MAJOR-UNIT amount directly (confirmed by
 * every reader: `CancelReservationAction`, `MarkNoShowAction`,
 * `PostNightlyRoomChargeAction` all multiply by 100 themselves when
 * they need cents ; the frontend's `formatCurrency()`/list page render
 * the raw value with no /100). This method used to multiply by 100
 * (nightly_rate: by 10000 — an extra order of magnitude on top) before
 * storing, writing values 100×/10000× too large — `numeric` overflow
 * for any realistic rate, and a silent 100× error on `line_total`
 * that never overflowed but was wrong. Fixed to store `$quote`'s
 * values as-is. {@see ConfirmReservationAction} read `total_amount`
 * as if it were already cents (matching this bug) — fixed in the
 * same lot to multiply by 100 on read, like `CancelReservationAction`
 * already did correctly.
 */
final class PersistReservationPricingAction extends \App\Domain\Support\BaseAction
{
    /**
     * @param  array{
     *     nights: int,
     *     currency: string,
     *     subtotal: string,
     *     tax_total: string,
     *     grand_total: string,
     *     nights_breakdown: array<int, array{date: string, price: string, currency: string}>,
     * }  $quote
     */
    public function apply(Reservation $reservation, array $quote): void
    {
        $this->transaction(function () use ($reservation, $quote): void {
            $reservation->update([
                'currency' => $quote['currency'],
                'total_amount' => $quote['grand_total'],
                'tax_amount' => $quote['tax_total'],
            ]);

            // We split the per-night breakdown across the reservation
            // lines. For V1, the simple case is one line covering the
            // whole stay — we attribute the nightly breakdown across
            // the line's nightly_rate × nights.
            $lines = $reservation->lines()->orderBy('check_in_date')->get();
            if ($lines->isEmpty()) {
                return;
            }
            $line = $lines->first();
            $nightlyRate = $lines->count() === 1
                ? bcdiv($quote['subtotal'], (string) $quote['nights'], 4)
                : '0.0000';
            $line->update([
                'nightly_rate' => $nightlyRate,
                'line_total' => $quote['grand_total'],
                'currency' => $quote['currency'],
            ]);
        });
    }
}
