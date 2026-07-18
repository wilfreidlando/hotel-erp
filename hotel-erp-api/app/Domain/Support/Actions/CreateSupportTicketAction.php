<?php

declare(strict_types=1);

namespace App\Domain\Support\Actions;

use App\Domain\Support\Actions\Inputs\CreateSupportTicketInput;
use App\Domain\Support\Events\SupportMessagePosted;
use App\Domain\Support\Events\SupportTicketOpened;
use App\Domain\Support\Models\SupportMessage;
use App\Domain\Support\Models\SupportTicket;
use App\Domain\Support\Enums\SupportAuthorKind;
use App\Domain\Support\Enums\SupportTicketStatus;
use App\Domain\Support\BaseSupportAction as BaseAction;
use Illuminate\Support\Carbon;

/**
 * Opens a new customer support ticket (Sprint 6B-3).
 *
 * Atomic flow inside one transaction:
 *   1. Persist the ticket (status = open).
 *   2. Persist the FIRST message (the customer's body).
 *   3. Set `last_message_at` on the ticket.
 *   4. Emit `SupportTicketOpened` (the Slack notifier / SLA
 *      scheduler listen on this).
 */
final class CreateSupportTicketAction extends BaseAction
{
    public function execute(CreateSupportTicketInput $input): SupportTicket
    {
        return $this->transaction(function () use ($input): SupportTicket {
            $now = Carbon::now();

            $ticket = SupportTicket::create([
                'group_id' => $input->group_id,
                'establishment_id' => $input->establishment_id,
                'created_by_user_id' => $input->created_by_user_id,
                'subject' => $input->subject,
                'category' => $input->category->value,
                'status' => SupportTicketStatus::OPEN->value,
                'priority' => $input->priority->value,
                'last_message_at' => $now,
            ]);

            $message = SupportMessage::create([
                'ticket_id' => $ticket->id,
                'author_user_id' => $input->created_by_user_id,
                'author_kind' => SupportAuthorKind::CUSTOMER->value,
                'body' => $input->body,
                'is_internal_note' => false,
            ]);

            $this->emit(new SupportTicketOpened(
                ticket: $ticket,
                firstMessage: $message,
                openedBy: \App\Domain\Identity\Models\User::find($input->created_by_user_id),
            ));

            return $ticket->refresh();
        });
    }
}
