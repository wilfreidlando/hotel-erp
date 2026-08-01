<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Exceptions;

use App\Domain\Reservation\Models\ReservationStatus;
use RuntimeException;

/**
 * HOTFIX-CHECKLIST Sprint HF1bis CK-T6:
 *   Thrown when an attempt is made to transition a reservation to a
 *   status not allowed by the state machine. Mapped to HTTP 409 with
 *   code `INVALID_TRANSITION` in bootstrap/app.php.
 */
final class InvalidReservationTransitionException extends RuntimeException
{
    public function __construct(
        public readonly ReservationStatus $from,
        public readonly ReservationStatus $to,
    ) {
        parent::__construct(sprintf(
            'Cannot transition reservation from %s to %s.',
            $from->value,
            $to->value,
        ));
    }
}