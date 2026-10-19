<?php

declare(strict_types=1);

namespace App\Mail\Identity;

use App\Support\Mail\TemplatedEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Welcome email sent right after a successful self-service
 * signup (origin = `self_service_signup`).
 *
 * Variables exposed to the template:
 *   - `$name`        — owner's display name
 *   - `$hotelName`   — the freshly-created establishment
 *   - `$planName`    — plan they trialed
 *   - `$trialDays`   — how long the trial lasts
 *   - `$loginUrl`    — direct link to the app
 *   - `$onboardingUrl` — direct link to the post-signup wizard
 */
final class WelcomeTenantOwnerEmail extends TemplatedEmail
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $name,
        public readonly string $hotelName,
        public readonly string $planName,
        public readonly int $trialDays,
        public readonly string $loginUrl,
        public readonly string $onboardingUrl,
        public readonly string $recipientEmail,
    ) {
        parent::__construct(category: 'welcome_tenant_owner');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Bienvenue chez Maison, {$this->name} ! Votre essai est activé.",
            to: [$this->recipientEmail],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.identity.welcome-tenant-owner',
            with: [
                'name' => $this->name,
                'hotelName' => $this->hotelName,
                'planName' => $this->planName,
                'trialDays' => $this->trialDays,
                'loginUrl' => $this->loginUrl,
                'onboardingUrl' => $this->onboardingUrl,
            ],
        );
    }
}
