<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Events;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a guarantee (card imprint, deposit, agency voucher) is
 * captured on the reservation. Triggers the reservation state-machine
 * step to GUARANTEED and unlocks the channel-confirmation callback.
 */
final class GuaranteeTaken extends DomainEvent
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly string $guaranteeType,
        public readonly string $actorId,
    ) {
        parent::__construct($reservation->establishment_id);
    }
}
