<?php

declare(strict_types=1);

namespace App\Mail\Identity;

use App\Support\Mail\TemplatedEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * D-086 — Alerte email « connexion depuis un nouvel appareil ».
 *
 * Envoyé par {@see \App\Listeners\Identity\NotifyNewDeviceLoginListener}
 * à chaque login depuis une combinaison (user_id, IP, user_agent)
 * jamais vue auparavant. L'alerte in-DB (table `notifications`)
 * reste l'artefact principal visible côté front ; cet email est
 * un canal redondant utile si l'utilisateur n'est pas connecté
 * au front au moment de la connexion.
 *
 * En dev : MailHog (`localhost:8025`). En prod : SMTP du tenant
 * (configuré via `config/mail.php`).
 */
final class NewDeviceLoginEmail extends TemplatedEmail
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $userName,
        public readonly string $recipientEmail,
        public readonly string $ipAddress,
        public readonly string $userAgent,
        public readonly string $loginAt,
        public readonly string $sessionsUrl,
    ) {
        parent::__construct(category: 'security_new_device');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[Sécurité] Connexion depuis un nouvel appareil',
            to: [$this->recipientEmail],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.identity.new-device-login',
            with: [
                'userName' => $this->userName,
                'ipAddress' => $this->ipAddress,
                'userAgent' => $this->userAgent,
                'loginAt' => $this->loginAt,
                'sessionsUrl' => $this->sessionsUrl,
            ],
        );
    }
}
