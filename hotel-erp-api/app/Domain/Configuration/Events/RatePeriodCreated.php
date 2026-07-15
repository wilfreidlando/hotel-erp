<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Events;

use App\Domain\Configuration\Models\RatePeriod;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a rate period (season) is created.
 */
final class RatePeriodCreated extends DomainEvent
{
    public function __construct(
        public readonly RatePeriod $ratePeriod,
        public readonly string $actorId,
    ) {
        parent::__construct($ratePeriod->establishment_id);
    }
}
