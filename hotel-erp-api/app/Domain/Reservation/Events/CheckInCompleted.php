<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Events;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\DomainEvent;

/**
 * Fired after a check-in completes successfully (folio opened, room
 * assigned, room status updated, reservation transition).
 *
 * Distinct from GuestCheckedIn (which is the domain-level statement
 * "the guest is now in-house") to allow different listeners to
 * subscribe: GuestCheckedIn triggers loyalty + welcome notifications,
 * CheckInCompleted triggers housekeeping + room-rack fan-out.
 */
final class CheckInCompleted extends DomainEvent
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly string $folioId,
        public readonly string $roomId,
        public readonly string $actorId,
    ) {
        parent::__construct(establishmentId: $reservation->establishment_id);
    }
}