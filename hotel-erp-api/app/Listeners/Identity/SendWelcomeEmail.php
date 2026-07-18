<?php

declare(strict_types=1);

namespace App\Listeners\Identity;

use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Events\UserCreated;
use App\Domain\Identity\Models\User;
use App\Mail\Identity\WelcomeGenericEmail;
use App\Mail\Identity\WelcomeVendorStaffEmail;
use App\Support\Mail\MailService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sends a welcome email to a freshly-created user, with the
 * body picked by the `origin` tag on the {@see UserCreated} event.
 *
 *   - `self_service_signup` → handled by a SEPARATE listener
 *     {@see \App\Listeners\Identity\SendTenantOwnerWelcomeEmail}
 *     that has access to the hotel + plan + trial context (it
 *     listens to {@see \App\Domain\Identity\Events\TenantProvisioned}).
 *     This listener still sends a minimal welcome so the user has
 *     a written record.
 *   - `vendor_staff_invite` → {@see WelcomeVendorStaffEmail}
 *     (carries the role + role description)
 *   - `invitation_accepted` / `admin_created` → simple generic welcome
 *
 * Queued via ShouldQueue so the request thread is never blocked
 * by the SMTP round-trip.
 */
final class SendWelcomeEmail implements ShouldQueue
{
    public function __construct(
        private readonly MailService $mail,
    ) {}

    public function handle(UserCreated $event): void
    {
        $user = $event->user;
        $loginUrl = rtrim((string) config('app.url'), '/') . '/login';

        match ($event->origin) {
            'vendor_staff_invite' => $this->sendVendorStaffWelcome($user, $loginUrl),
            'invitation_accepted', 'admin_created' => $this->sendGenericWelcome($user, $loginUrl),
            // self_service_signup has its own dedicated listener
            // (richer context). We don't send a duplicate from here.
            default => null,
        };
    }

    private function sendGenericWelcome(User $user, string $loginUrl): void
    {
        $this->mail->send(new WelcomeGenericEmail(
            name: $user->name,
            recipientEmail: $user->email,
            loginUrl: $loginUrl,
        ));
    }

    private function sendVendorStaffWelcome(User $user, string $loginUrl): void
    {
        $role = $user->vendor_role instanceof VendorRole
            ? $user->vendor_role
            : VendorRole::SUPER_ADMIN;
        $this->mail->send(new WelcomeVendorStaffEmail(
            name: $user->name,
            roleLabel: $role->label(),
            roleDescription: $role->description(),
            recipientEmail: $user->email,
            loginUrl: $loginUrl,
        ));
    }
}
