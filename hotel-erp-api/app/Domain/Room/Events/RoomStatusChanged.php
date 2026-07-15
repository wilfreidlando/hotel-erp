<?php

declare(strict_types=1);

namespace App\Domain\Room\Events;

use App\Domain\Room\Models\Room;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a room's status is changed.
 */
final class RoomStatusChanged extends DomainEvent
{
    public function __construct(
        public readonly Room $room,
        public readonly string $previousStatus,
        public readonly string $newStatus,
        public readonly string $actorId,
        public readonly ?string $terminalId = null,
        public readonly ?string $reason = null,
    ) {
        parent::__construct($room->establishment_id);
    }
}
