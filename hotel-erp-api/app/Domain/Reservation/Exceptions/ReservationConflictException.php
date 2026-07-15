<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Exceptions;

use App\Domain\Reservation\Models\Reservation;
use RuntimeException;

/**
 * Raised by {@see \App\Domain\Reservation\Actions\UpsertReservationAction}
 * when an incoming offline write carries a Lamport sequence that is
 * older than what the server already has. ADR-0004 mandates that the
 * server keeps the newer state and tells the client to discard its
 * stale write — typically by returning HTTP 409 with a stable code.
 */
final class ReservationConflictException extends RuntimeException
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly int $incomingLamportSeq,
        ?string $message = null,
    ) {
        parent::__construct($message ?? sprintf(
            "Stale reservation write rejected (incoming lamport_seq=%d, server=%d).",
            $incomingLamportSeq,
            $reservation->lamport_seq,
        ));
    }
}
