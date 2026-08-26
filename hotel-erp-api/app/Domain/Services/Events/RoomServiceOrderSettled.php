<?php

declare(strict_types=1);

namespace App\Domain\Services\Events;

use App\Domain\Services\Models\ServiceOrder;
use App\Domain\Support\DomainEvent;

/**
 * Fired when a Room Service order has been fully paid and is on its
 * way to the guest. Triggers the stock decrement listener
 * (`DecrementStockFromRoomServiceListener` — wired in PR #3.2).
 *
 * Distinct from `RoomServiceOrderCreated`: a created order is just a
 * workflow event (kitchen must prepare it); a settled order has money
 * attached and stock must be removed (ADR-0029 §1 — decrement at
 * settle, not at send-to-kitchen).
 */
final readonly class RoomServiceOrderSettled extends DomainEvent
{
    public function __construct(
        public ServiceOrder $order,
        string $establishmentId,
    ) {
        parent::__construct($establishmentId);
    }
}
