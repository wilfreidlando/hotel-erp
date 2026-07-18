<?php

declare(strict_types=1);

namespace App\Domain\Support\Events;

use App\Domain\Support\Enums\SupportTicketStatus;
use App\Domain\Support\Models\SupportTicket;

/**
 * A ticket's status changed (open → in_progress → resolved → closed).
 * Triggers the SLA breach detection + audit log.
 */
final class SupportTicketStatusChanged
{
    public function __construct(
        public readonly SupportTicket $ticket,
        public readonly SupportTicketStatus $previousStatus,
        public readonly SupportTicketStatus $newStatus,
        public readonly string $actorId,
    ) {}
}
