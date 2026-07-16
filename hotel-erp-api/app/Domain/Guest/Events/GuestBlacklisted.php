<?php

declare(strict_types=1);

namespace App\Domain\Guest\Events;

use App\Domain\Guest\Models\Guest;
use App\Domain\Support\DomainEvent;

final readonly class GuestBlacklisted implements DomainEvent
{
    public function __construct(
        public Guest $guest,
        public string $reason,
        public string $authorizingUserId,
    ) {}
}
