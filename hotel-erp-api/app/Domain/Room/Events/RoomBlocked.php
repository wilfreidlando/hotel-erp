<?php

declare(strict_types=1);

namespace App\Domain\Room\Events;

use App\Domain\Room\Models\Room;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a room is blocked (any reason).
 */
final class RoomBlocked extends DomainEvent
{
    public function __construct(
        public readonly Room $room,
        public readonly string $actorId,
        public readonly ?string $reason = null,
        public readonly ?\DateTimeInterface $blockedUntil = null,
    ) {
        parent::__construct($room->establishment_id);
    }
}
