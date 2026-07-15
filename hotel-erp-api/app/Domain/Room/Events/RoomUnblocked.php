<?php

declare(strict_types=1);

namespace App\Domain\Room\Events;

use App\Domain\Room\Models\Room;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a blocked room is unblocked.
 */
final class RoomUnblocked extends DomainEvent
{
    public function __construct(
        public readonly Room $room,
        public readonly string $previousStatus,
        public readonly string $actorId,
    ) {
        parent::__construct($room->establishment_id);
    }
}
