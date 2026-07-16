<?php

declare(strict_types=1);

namespace App\Domain\Services\Events;

use App\Domain\Services\Models\SpaBooking;
use App\Domain\Support\DomainEvent;

final readonly class SpaBookingCreated implements DomainEvent
{
    public function __construct(public SpaBooking $booking) {}
}
