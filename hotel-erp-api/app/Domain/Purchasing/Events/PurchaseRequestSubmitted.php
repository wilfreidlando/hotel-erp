<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Events;

use App\Domain\Purchasing\Models\PurchaseRequest;
use App\Domain\Support\DomainEvent;

final class PurchaseRequestSubmitted extends DomainEvent
{
    public function __construct(
        public readonly PurchaseRequest $request,
        public readonly string $actorUserId,
    ) {
        parent::__construct($request->establishment_id);
    }
}
