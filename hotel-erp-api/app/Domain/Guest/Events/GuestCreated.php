<?php

declare(strict_types=1);

namespace App\Domain\Guest\Events;

use App\Domain\Guest\Models\Guest;
use App\Domain\Support\DomainEvent;

final readonly class GuestCreated implements DomainEvent
{
    public function __construct(public Guest $guest) {}
}
