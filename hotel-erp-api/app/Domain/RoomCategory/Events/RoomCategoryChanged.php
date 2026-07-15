<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Events;

use App\Domain\Room\Models\Room;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a room is moved from one category to another.
 *
 * Vol.1 §Module 3 Règle de gestion:
 *   "Un changement de catégorie d'une chambre doit conserver
 *    l'historique des tarifs appliqués."
 *
 * The event carries both the previous and new rates so listeners
 * (analytics, housekeeping) can react to the move.
 */
final class RoomCategoryChanged extends DomainEvent
{
    public function __construct(
        public readonly Room $room,
        public readonly ?RoomCategory $previousCategory,
        public readonly RoomCategory $newCategory,
        public readonly string $previousRate,
        public readonly string $newRate,
        public readonly string $actorId,
        public readonly ?string $reason,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
