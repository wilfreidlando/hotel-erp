<?php

declare(strict_types=1);

namespace App\Mail\Support;

use App\Support\Mail\TemplatedEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email sent to the customer when a vendor replies to one of
 * their support tickets. Only sent for non-internal messages
 * (the customer must not see team-only notes).
 */
final class SupportVendorReplyEmail extends TemplatedEmail
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $customerName,
        public readonly string $ticketSubject,
        public readonly string $ticketCategory,
        public readonly string $ticketPriority,
        public readonly string $messageBody,
        public readonly string $recipientEmail,
        public readonly string $ticketUrl,
    ) {
        parent::__construct(category: 'support_vendor_reply');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[Maison · Support] Réponse à votre ticket : {$this->ticketSubject}",
            to: [$this->recipientEmail],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.support.vendor-reply',
            with: [
                'customerName' => $this->customerName,
                'ticketSubject' => $this->ticketSubject,
                'ticketCategory' => $this->ticketCategory,
                'ticketPriority' => $this->ticketPriority,
                'messageBody' => $this->messageBody,
                'ticketUrl' => $this->ticketUrl,
            ],
        );
    }
}
