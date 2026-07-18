<?php

declare(strict_types=1);

namespace App\Domain\Support\Events;

use App\Domain\Identity\Models\User;
use App\Domain\Support\Enums\SupportTicketStatus;
use App\Domain\Support\Models\SupportMessage;
use App\Domain\Support\Models\SupportTicket;
use App\Domain\Support\Enums\SupportAuthorKind;
use App\Domain\Support\Enums\SupportTicketCategory;
use App\Domain\Support\Enums\SupportTicketPriority;

/**
 * A new ticket was opened. Listeners (typical):
 *   - Send the vendor team a Slack notification
 *   - Audit log entry
 *   - Schedule the SLA timer (24h first response)
 */
final class SupportTicketOpened
{
    public function __construct(
        public readonly SupportTicket $ticket,
        public readonly SupportMessage $firstMessage,
        public readonly User $openedBy,
    ) {}
}
