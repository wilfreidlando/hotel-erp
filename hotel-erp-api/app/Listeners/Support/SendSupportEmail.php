<?php

declare(strict_types=1);

namespace App\Listeners\Support;

use App\Domain\Support\Enums\SupportAuthorKind;
use App\Domain\Support\Events\SupportMessagePosted;
use App\Domain\Support\Events\SupportTicketOpened;
use App\Domain\Support\Models\SupportMessage;
use App\Domain\Support\Models\SupportTicket;
use App\Mail\Support\SupportTicketOpenedEmail;
use App\Mail\Support\SupportVendorReplyEmail;
use App\Support\Mail\MailService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Centralised outbound mail for the support module (Sprint 6B-3+).
 *
 *   - {@see SupportTicketOpened} → notify the vendor support
 *     mailbox (the team sees the ticket in the platform console
 *     AND receives an email copy for redundancy).
 *   - {@see SupportMessagePosted} (vendor reply) → notify the
 *     customer that someone from Maison answered. Internal notes
 *     are silently dropped.
 *
 * Listens to BOTH events; the handler dispatches by event type.
 */
final class SendSupportEmail implements ShouldQueue
{
    /** Mailbox that receives new-ticket notifications. Falls back
     *  to the platform support shared inbox if not set. */
    private const VENDOR_INBOX = 'support@hotel-erp.local';

    public function __construct(
        private readonly MailService $mail,
    ) {}

    public function handle(SupportTicketOpened|SupportMessagePosted $event): void
    {
        if ($event instanceof SupportTicketOpened) {
            $this->handleTicketOpened($event);
            return;
        }
        if ($event instanceof SupportMessagePosted) {
            $this->handleMessagePosted($event);
        }
    }

    private function handleTicketOpened(SupportTicketOpened $event): void
    {
        $ticket = $event->ticket;
        $firstMessage = $event->firstMessage;
        $opener = $event->openedBy;
        $hotel = $ticket->establishment?->name ?? '—';

        $this->mail->send(new SupportTicketOpenedEmail(
            customerName: $opener?->name ?? '—',
            customerEmail: $opener?->email ?? '—',
            hotelName: $hotel,
            ticketSubject: $ticket->subject,
            ticketCategory: $ticket->category?->label() ?? '—',
            ticketPriority: $ticket->priority?->label() ?? '—',
            ticketBody: $firstMessage->body,
            recipientEmail: self::VENDOR_INBOX,
            ticketUrl: $this->platformUrl("/platform/support/tickets/{$ticket->id}"),
        ));
    }

    private function handleMessagePosted(SupportMessagePosted $event): void
    {
        if ($event->authorKind !== SupportAuthorKind::VENDOR) {
            return; // only notify the customer on vendor replies
        }
        $message = $event->message;
        if ($message->is_internal_note) {
            return; // internal notes are not visible to the customer
        }
        $ticket = $event->ticket;
        $customer = $ticket->createdBy;
        if ($customer === null) {
            return;
        }

        $this->mail->send(new SupportVendorReplyEmail(
            customerName: $customer->name,
            ticketSubject: $ticket->subject,
            ticketCategory: $ticket->category?->label() ?? '—',
            ticketPriority: $ticket->priority?->label() ?? '—',
            messageBody: $message->body,
            recipientEmail: $customer->email,
            ticketUrl: $this->ownerUrl("/support"),
        ));
    }

    private function platformUrl(string $path): string
    {
        return rtrim((string) config('app.url'), '/') . $path;
    }

    private function ownerUrl(string $path): string
    {
        $base = rtrim((string) config('app.frontend_url', config('app.url')), '/');
        return $base . $path;
    }
}
