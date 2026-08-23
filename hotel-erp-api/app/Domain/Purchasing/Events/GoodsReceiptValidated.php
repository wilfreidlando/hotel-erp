<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Events;

use App\Domain\Purchasing\Models\GoodsReceipt;
use App\Domain\Support\DomainEvent;

final class GoodsReceiptValidated extends DomainEvent
{
    public function __construct(
        public readonly GoodsReceipt $receipt,
        public readonly string $actorUserId,
    ) {
        parent::__construct($receipt->establishment_id);
    }
}
