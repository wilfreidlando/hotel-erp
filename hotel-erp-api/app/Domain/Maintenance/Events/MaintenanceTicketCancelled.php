<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Events;

use App\Domain\Maintenance\Models\MaintenanceTicket;
use App\Domain\Support\DomainEvent;

/**
 * Domain event: a maintenance ticket has been cancelled (reached
 * CANCELLED terminal state).
 */
final class MaintenanceTicketCancelled extends DomainEvent
{
    public function __construct(
        public readonly MaintenanceTicket $ticket,
        public readonly string $actorId,
        public readonly ?string $reason,
    ) {
        parent::__construct($ticket->establishment_id);
    }
}
