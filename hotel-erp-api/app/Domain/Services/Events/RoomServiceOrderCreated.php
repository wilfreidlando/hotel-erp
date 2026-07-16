<?php

declare(strict_types=1);

namespace App\Domain\Services\Events;

use App\Domain\Services\Models\ServiceOrder;
use App\Domain\Support\DomainEvent;

final readonly class RoomServiceOrderCreated implements DomainEvent
{
    public function __construct(public ServiceOrder $order) {}
}
