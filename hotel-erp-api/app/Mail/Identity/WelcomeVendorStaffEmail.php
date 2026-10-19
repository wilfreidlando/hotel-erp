<?php

declare(strict_types=1);

namespace App\Mail\Identity;

use App\Support\Mail\TemplatedEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Welcome email for a vendor staff member just invited by a
 * super_admin. The body briefly explains the role and points
 * them to the platform console.
 */
final class WelcomeVendorStaffEmail extends TemplatedEmail
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $name,
        public readonly string $roleLabel,
        public readonly string $roleDescription,
        public readonly string $recipientEmail,
        public readonly string $loginUrl,
    ) {
        parent::__construct(category: 'welcome_vendor_staff');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Bienvenue dans l'équipe Maison, {$this->name}",
            to: [$this->recipientEmail],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.identity.welcome-vendor-staff',
            with: [
                'name' => $this->name,
                'roleLabel' => $this->roleLabel,
                'roleDescription' => $this->roleDescription,
                'loginUrl' => $this->loginUrl,
            ],
        );
    }
}
