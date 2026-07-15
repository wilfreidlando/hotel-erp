<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Events;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\DomainEvent;

final class EstablishmentArchived extends DomainEvent
{
    public function __construct(
        public readonly Establishment $establishment,
        public readonly string $previousStatus,
        public readonly string $actorId,
        public readonly ?string $reason,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
