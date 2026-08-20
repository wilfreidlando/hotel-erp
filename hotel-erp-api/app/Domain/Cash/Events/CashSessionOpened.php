<?php

declare(strict_types=1);

namespace App\Domain\Cash\Events;

use App\Domain\Cash\Models\CashSession;
use App\Domain\Support\DomainEvent;

final class CashSessionOpened extends DomainEvent
{
    public function __construct(
        public readonly CashSession $session,
        public readonly string $actorId,
    ) {
        parent::__construct(establishmentId: $session->establishment_id);
    }
}
