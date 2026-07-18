<?php

declare(strict_types=1);

namespace App\Domain\Support\Events;

use App\Domain\Support\Enums\SupportAuthorKind;
use App\Domain\Support\Models\SupportMessage;
use App\Domain\Support\Models\SupportTicket;

/**
 * A message was added to a ticket (either side). Listeners
 * (typical): email the recipient, push the in-app notification,
 * update the ticket's `last_message_at` (handled in the action).
 */
final class SupportMessagePosted
{
    public function __construct(
        public readonly SupportTicket $ticket,
        public readonly SupportMessage $message,
        public readonly SupportAuthorKind $authorKind,
    ) {}
}
