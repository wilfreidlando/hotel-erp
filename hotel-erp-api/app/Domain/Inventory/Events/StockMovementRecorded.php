<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Events;

use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Inventory\Models\StockMovement;
use App\Domain\Support\DomainEvent;

/**
 * Fired every time a stock movement is recorded.
 *
 * Listeners (queued except recompute + threshold check which are sync):
 *  - RecomputeStockLevelListener (sync, inline)
 *  - CheckReorderThresholdListener (sync)
 *  - NotifyLowStockListener (queue)
 *  - BroadcastStockChangeReverbListener (queue)
 */
final class StockMovementRecorded extends DomainEvent
{
    public function __construct(
        public readonly StockMovement $movement,
        public readonly string $actorUserId,
    ) {
        parent::__construct(establishmentId: $this->movement->establishment_id);
    }

    public function type(): StockMovementType
    {
        return $this->movement->type;
    }

    public function quantitySigned(): float
    {
        return (float) $this->movement->quantity;
    }
}
