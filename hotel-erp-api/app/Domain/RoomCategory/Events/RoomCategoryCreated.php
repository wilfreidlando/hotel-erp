<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Events;

use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a new room category is created.
 */
final class RoomCategoryCreated extends DomainEvent
{
    public function __construct(
        public readonly RoomCategory $roomCategory,
        public readonly string $actorId,
    ) {
        parent::__construct($roomCategory->establishment_id);
    }
}
