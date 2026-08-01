<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Events;

use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Support\DomainEvent;

final class StockTransferCompleted extends DomainEvent
{
    public function __construct(
        public readonly StockTransfer $transfer,
        public readonly string $actorUserId,
    ) {
        parent::__construct(establishmentId: $transfer->establishment_id);
    }
}
