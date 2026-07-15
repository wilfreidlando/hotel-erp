<?php

declare(strict_types=1);

namespace App\Domain\Room\Events;

use App\Domain\Room\Models\Room;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a new room is created.
 */
final class RoomCreated extends DomainEvent
{
    public function __construct(
        public readonly Room $room,
        public readonly string $actorId,
    ) {
        parent::__construct($room->establishment_id);
    }
}
