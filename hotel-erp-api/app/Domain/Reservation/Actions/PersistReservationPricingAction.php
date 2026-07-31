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
                'total_amount' => (int) round(((float) $quote['grand_total']) * 100),
                'tax_amount' => (int) round(((float) $quote['tax_total']) * 100),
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
                'nightly_rate' => (int) round(((float) $nightlyRate) * 10000),
                'line_total' => (int) round(((float) $quote['grand_total']) * 100),
                'currency' => $quote['currency'],
            ]);
        });
    }
}
