<?php

declare(strict_types=1);

namespace App\Listeners\Identity;

use App\Domain\Identity\Events\TenantProvisioned;
use App\Mail\Identity\WelcomeTenantOwnerEmail;
use App\Support\Mail\MailService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sends the rich welcome email to a freshly-onboarded tenant
 * owner, carrying the hotel name, the plan, and the trial length
 * so the user has a written summary of what was just provisioned.
 *
 * This is a SEPARATE listener (not folded into
 * {@see \App\Listeners\Identity\SendWelcomeEmail}) because it
 * listens to {@see TenantProvisioned} which carries the full
 * context (group + establishment + subscription) — whereas
 * {@see \App\Domain\Identity\Events\UserCreated} only carries
 * the user.
 */
final class SendTenantOwnerWelcomeEmail implements ShouldQueue
{
    public function __construct(
        private readonly MailService $mail,
    ) {}

    public function handle(TenantProvisioned $event): void
    {
        $owner = $event->owner;
        $hotel = $event->establishment;
        $plan = $event->subscription->plan;
        $base = rtrim((string) config('app.url'), '/');

        $this->mail->send(new WelcomeTenantOwnerEmail(
            name: $owner->name,
            hotelName: $hotel->name,
            planName: $plan?->name ?? '—',
            trialDays: $plan?->trial_days ?? 14,
            recipientEmail: $owner->email,
            loginUrl: "{$base}/dashboard",
            onboardingUrl: "{$base}/onboarding",
        ));
    }
}
