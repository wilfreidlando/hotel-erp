<?php

declare(strict_types=1);

namespace App\Domain\Room\Events;

use App\Domain\Room\Models\Room;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a room is marked as cleaned by the housekeeping
 * team. The current status is expected to be VACANT_DIRTY
 * (chambre sale) or BLOCKED_CLEANING. The listener is responsible
 * for moving the room to VACANT_CLEAN.
 */
final class HousekeepingCompleted extends DomainEvent
{
    public function __construct(
        public readonly Room $room,
        public readonly ?int $actualMinutes,
        public readonly string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
