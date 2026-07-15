<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Exceptions;

use App\Domain\Reservation\Models\ReservationStatus;
use RuntimeException;

/**
 * Raised when a transition is attempted that the state machine
 * forbids (e.g. CANCELLED → CHECKED_IN, CHECKED_OUT → CHECKED_IN).
 *
 * The {@see ReservationStatus::canTransitionTo()} method is the
 * single source of truth — call sites should query it before mutating
 * and throw this exception if the transition is illegal.
 */
final class ReservationInvalidTransitionException extends RuntimeException
{
    public function __construct(
        public readonly ReservationStatus $from,
        public readonly ReservationStatus $to,
        ?string $message = null,
    ) {
        parent::__construct($message ?? sprintf(
            "Reservation cannot transition from '%s' to '%s'.",
            $from->value,
            $to->value,
        ));
    }
}
