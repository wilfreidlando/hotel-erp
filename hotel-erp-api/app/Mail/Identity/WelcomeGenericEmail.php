<?php

declare(strict_types=1);

namespace App\Mail\Identity;

use App\Support\Mail\TemplatedEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Generic welcome email — used for the `invitation_accepted` and
 * `admin_created` origins (a simple "Welcome, you can now log in").
 * For self-service signups, see {@see WelcomeTenantOwnerEmail}
 * which carries the hotel + plan + trial context.
 */
final class WelcomeGenericEmail extends TemplatedEmail
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $name,
        public readonly string $recipientEmail,
        public readonly string $loginUrl,
    ) {
        parent::__construct(category: 'welcome_generic');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Bienvenue chez Maison, {$this->name}",
            to: [$this->recipientEmail],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.identity.welcome-generic',
            with: [
                'name' => $this->name,
                'loginUrl' => $this->loginUrl,
            ],
        );
    }
}
