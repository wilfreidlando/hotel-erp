<?php

declare(strict_types=1);

namespace App\Domain\Guest\Events;

use App\Domain\Guest\Models\Guest;
use App\Domain\Support\DomainEvent;

final class GuestCreated extends DomainEvent
{
    public function __construct(public readonly Guest $guest)
    {
        parent::__construct($guest->establishment_id);
    }
}
