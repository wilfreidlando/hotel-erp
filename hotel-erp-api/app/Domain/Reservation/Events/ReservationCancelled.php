<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Events;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a reservation is cancelled. Listeners must:
 *   - free the inventory (return any assigned rooms to availability)
 *   - refund / void the guarantee according to the cancellation policy
 *   - push a "cancelled" notification to the channel
 */
final class ReservationCancelled extends DomainEvent
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly string $actorId,
        public readonly ?string $reason = null,
    ) {
        parent::__construct($reservation->establishment_id);
    }
}
