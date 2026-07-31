<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Exceptions;

use RuntimeException;

/**
 * Sprint B2 — HOTFIX-CHECKLIST.md#c2.
 *
 * Thrown when the price computed at confirm / extend time has drifted
 * more than the configured tolerance against the price snapshotted at
 * quote / create time. The reservation is NOT confirmed in this
 * case — the operator must re-quote and re-confirm.
 *
 * Default tolerance: 5 % (configurable in the rate plan settings).
 */
final class ReservationPriceDriftException extends RuntimeException
{
    public static function forReservation(
        string $reservationId,
        int $oldTotalCents,
        int $newTotalCents,
    ): self {
        $delta = $newTotalCents - $oldTotalCents;
        $sign = $delta >= 0 ? '+' : '';
        return new self(sprintf(
            'Reservation %s price drifted beyond tolerance: was %d cents, '
            .'would be %d cents (delta %s%d cents). Re-quote and confirm again.',
            $reservationId,
            $oldTotalCents,
            $newTotalCents,
            $sign,
            $delta,
        ));
    }
}