<?php

declare(strict_types=1);

namespace App\Domain\Support\Actions;

use App\Domain\Support\Actions\Inputs\ReplySupportTicketInput;
use App\Domain\Support\Enums\SupportAuthorKind;
use App\Domain\Support\Enums\SupportTicketStatus;
use App\Domain\Support\Events\SupportMessagePosted;
use App\Domain\Support\Events\SupportTicketStatusChanged;
use App\Domain\Support\Models\SupportMessage;
use App\Domain\Support\Models\SupportTicket;
use App\Domain\Support\BaseSupportAction as BaseAction;
use Illuminate\Support\Carbon;

/**
 * Adds a message to an existing ticket.
 *
 * Two author kinds are supported:
 *   - `customer` (default) — the call comes from the authenticated
 *     owner's session. Body visible to both sides.
 *   - `vendor` — the call comes from a `super_admin` /
 *     `vendor.support` staff member. Body visible to both sides.
 *   - `internal_note = true` — vendor-only message, hidden from the
 *     customer when listing their tickets.
 *
 * Side effects:
 *   - Sets `last_message_at` on the ticket.
 *   - On the FIRST vendor reply of an `open` ticket, sets
 *     `first_response_at` (used for SLA tracking) and flips the
 *     status to `in_progress`.
 *   - If a customer replies to a `waiting_customer` ticket, the
 *     status flips back to `in_progress`.
 */
final class ReplySupportTicketAction extends BaseAction
{
    public function execute(ReplySupportTicketInput $input): SupportMessage
    {
        return $this->transaction(function () use ($input): SupportMessage {
            $ticket = SupportTicket::query()
                ->with('createdBy')
                ->findOrFail($input->ticket_id);

            if ($ticket->status === SupportTicketStatus::CLOSED) {
                throw new \App\Domain\Support\Exceptions\ClosedTicketException(
                    'Ce ticket est fermé. Créez un nouveau ticket pour continuer.'
                );
            }

            $author = \App\Domain\Identity\Models\User::find($input->author_user_id);
            $isVendor = $author !== null
                && $author->isPlatformAdmin();

            $authorKind = $isVendor
                ? SupportAuthorKind::VENDOR
                : SupportAuthorKind::CUSTOMER;

            $message = SupportMessage::create([
                'ticket_id' => $ticket->id,
                'author_user_id' => $input->author_user_id,
                'author_kind' => $authorKind->value,
                'body' => $input->body,
                'is_internal_note' => $input->is_internal_note && $isVendor,
            ]);

            $now = Carbon::now();
            $previousStatus = $ticket->status;

            $updates = ['last_message_at' => $now];

            // First vendor reply → SLA starts ticking from now.
            if ($isVendor
                && $ticket->first_response_at === null
                && ! $input->is_internal_note
            ) {
                $updates['first_response_at'] = $now;
                if ($ticket->status === SupportTicketStatus::OPEN) {
                    $updates['status'] = SupportTicketStatus::IN_PROGRESS->value;
                }
            }

            // Customer replies after a vendor question → back to in_progress.
            if (! $isVendor
                && $ticket->status === SupportTicketStatus::WAITING_CUSTOMER
            ) {
                $updates['status'] = SupportTicketStatus::IN_PROGRESS->value;
            }

            if (count($updates) > 1) {
                $ticket->update($updates);
            } else {
                $ticket->update($updates);
            }

            $this->emit(new SupportMessagePosted(
                ticket: $ticket->refresh(),
                message: $message,
                authorKind: $authorKind,
            ));

            if (isset($updates['status']) && $updates['status'] !== $previousStatus->value) {
                $this->emit(new SupportTicketStatusChanged(
                    ticket: $ticket,
                    previousStatus: $previousStatus,
                    newStatus: $ticket->status,
                    actorId: $input->author_user_id,
                ));
            }

            return $message;
        });
    }
}
