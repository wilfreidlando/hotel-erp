<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Events;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\DomainEvent;

/**
 * Fired after a check-out completes successfully (folios closed if
 * balanced, room marked VACANT_DIRTY, reservation CHECKED_OUT).
 *
 * Listeners (planned Sprint M2):
 *   - satisfaction survey trigger
 *   - guest profile history update
 *   - revenue posting (already-handled by FolioClosed listener)
 */
final class CheckOutCompleted extends DomainEvent
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly array $closedFolioIds,
        public readonly string $actorId,
    ) {
        parent::__construct(establishmentId: $reservation->establishment_id);
    }
}