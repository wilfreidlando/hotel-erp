<?php

declare(strict_types=1);

namespace App\Mail\Identity;

use App\Support\Mail\TemplatedEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Password-reset email. The reset link is signed by Laravel's
 * `UrlSigner` and expires after 60 minutes (configured in
 * `auth.passwords.users` in `config/auth.php`).
 */
final class PasswordResetEmail extends TemplatedEmail
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $name,
        public readonly string $resetUrl,
        public readonly int $expiresInMinutes,
        public readonly string $recipientEmail,
    ) {
        parent::__construct(category: 'password_reset');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Réinitialisation de votre mot de passe Maison',
            to: [$this->recipientEmail],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.identity.password-reset',
            with: [
                'name' => $this->name,
                'resetUrl' => $this->resetUrl,
                'expiresInMinutes' => $this->expiresInMinutes,
            ],
        );
    }
}
