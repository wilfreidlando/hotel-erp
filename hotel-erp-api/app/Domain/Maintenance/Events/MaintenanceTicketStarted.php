<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Events;

use App\Domain\Maintenance\Models\MaintenanceTicket;
use App\Domain\Support\DomainEvent;

/**
 * Domain event: a maintenance ticket transitioned from OPEN or
 * IN_PROGRESS into IN_PROGRESS.
 */
final class MaintenanceTicketStarted extends DomainEvent
{
    public function __construct(
        public readonly MaintenanceTicket $ticket,
        public readonly string $actorId,
    ) {
        parent::__construct($ticket->establishment_id);
    }
}
