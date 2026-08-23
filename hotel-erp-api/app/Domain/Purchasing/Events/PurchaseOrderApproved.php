<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Events;

use App\Domain\Purchasing\Models\PurchaseOrder;
use App\Domain\Support\DomainEvent;

final class PurchaseOrderApproved extends DomainEvent
{
    public function __construct(
        public readonly PurchaseOrder $order,
        public readonly string $actorUserId,
    ) {
        parent::__construct($order->establishment_id);
    }
}
