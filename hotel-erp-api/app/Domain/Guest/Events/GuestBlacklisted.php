<?php

declare(strict_types=1);

namespace App\Domain\Guest\Events;

use App\Domain\Guest\Models\Guest;
use App\Domain\Support\DomainEvent;

final class GuestBlacklisted extends DomainEvent
{
    public function __construct(
        public readonly Guest $guest,
        public readonly string $reason,
        public readonly string $authorizingUserId,
    ) {
        parent::__construct($guest->establishment_id);
    }
}
