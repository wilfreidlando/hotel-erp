<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Events;

use App\Domain\Inventory\Models\StockInventoryCount;
use App\Domain\Support\DomainEvent;

final class InventoryCountStarted extends DomainEvent
{
    public function __construct(
        public readonly StockInventoryCount $count,
        public readonly string $actorUserId,
    ) {
        parent::__construct(establishmentId: $count->establishment_id);
    }
}
