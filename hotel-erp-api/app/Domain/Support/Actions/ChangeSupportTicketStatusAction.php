<?php

declare(strict_types=1);

namespace App\Domain\Support\Actions;

use App\Domain\Support\Enums\SupportTicketStatus;
use App\Domain\Support\Events\SupportTicketStatusChanged;
use App\Domain\Support\Models\SupportTicket;
use App\Domain\Support\BaseSupportAction as BaseAction;
use Illuminate\Support\Carbon;

/**
 * Vendor-side status transition.
 *
 * Validates the transition against {@see SupportTicketStatus::allowedTransitions()}
 * and emits {@see SupportTicketStatusChanged} so the SLA tracker
 * can update `resolved_at` / `closed_at`.
 */
final class ChangeSupportTicketStatusAction extends BaseAction
{
    public function execute(string $ticketId, SupportTicketStatus $newStatus, string $actorId): SupportTicket
    {
        return $this->transaction(function () use ($ticketId, $newStatus, $actorId): SupportTicket {
            $ticket = SupportTicket::query()->findOrFail($ticketId);
            $previous = $ticket->status;

            if (! in_array($newStatus, $previous->allowedTransitions(), true)) {
                throw new \App\Domain\Support\Exceptions\InvalidStatusTransitionException(
                    "Transition invalide : {$previous->label()} → {$newStatus->label()}."
                );
            }

            $now = Carbon::now();
            $updates = ['status' => $newStatus->value];

            if ($newStatus === SupportTicketStatus::RESOLVED && $previous !== SupportTicketStatus::RESOLVED) {
                $updates['resolved_at'] = $now;
            }
            if ($newStatus === SupportTicketStatus::CLOSED && $previous !== SupportTicketStatus::CLOSED) {
                $updates['closed_at'] = $now;
            }

            $ticket->update($updates);

            $this->emit(new SupportTicketStatusChanged(
                ticket: $ticket->refresh(),
                previousStatus: $previous,
                newStatus: $newStatus,
                actorId: $actorId,
            ));

            return $ticket->refresh();
        });
    }
}
