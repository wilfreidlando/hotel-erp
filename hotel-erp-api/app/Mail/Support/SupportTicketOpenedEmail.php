<?php

declare(strict_types=1);

namespace App\Mail\Support;

use App\Support\Mail\TemplatedEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email sent to the **vendor support mailbox** when a customer
 * opens a new ticket. The vendor team (super_admin / support /
 * engineering) sees the ticket in their platform console
 * (`/platform/support`) and a copy lands in the shared inbox
 * for redundancy.
 */
final class SupportTicketOpenedEmail extends TemplatedEmail
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $customerName,
        public readonly string $customerEmail,
        public readonly string $hotelName,
        public readonly string $ticketSubject,
        public readonly string $ticketCategory,
        public readonly string $ticketPriority,
        public readonly string $ticketBody,
        public readonly string $recipientEmail,
        public readonly string $ticketUrl,
    ) {
        parent::__construct(category: 'support_ticket_opened');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[Nouveau ticket · {$this->ticketPriority}] {$this->ticketSubject}",
            to: [$this->recipientEmail],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.support.ticket-opened',
            with: [
                'customerName' => $this->customerName,
                'customerEmail' => $this->customerEmail,
                'hotelName' => $this->hotelName,
                'ticketSubject' => $this->ticketSubject,
                'ticketCategory' => $this->ticketCategory,
                'ticketPriority' => $this->ticketPriority,
                'ticketBody' => $this->ticketBody,
                'ticketUrl' => $this->ticketUrl,
            ],
        );
    }
}
