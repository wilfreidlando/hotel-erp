<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Events;

use Illuminate\Support\Collection;

/**
 * Domain event: the daily housekeeping plan was generated from
 * today's checkouts (or any future trigger). The `tasks` collection
 * carries the freshly-created rows (status = PENDING).
 */
final class HousekeepingDailyPlanGenerated extends \App\Domain\Support\DomainEvent
{
    public function __construct(
        string $establishmentId,
        public readonly \DateTimeInterface $date,
        public readonly Collection $tasks,
    ) {
        parent::__construct($establishmentId);
    }
}
