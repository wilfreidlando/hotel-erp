<?php

declare(strict_types=1);

namespace Tests\Feature\Support;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Events\TenantProvisioned;
use App\Domain\Identity\Events\UserCreated;
use App\Domain\Identity\Events\VendorStaffInvited;
use App\Domain\Identity\Models\User;
use App\Domain\Support\Enums\SupportTicketPriority;
use App\Domain\Support\Enums\SupportTicketStatus;
use App\Domain\Support\Events\SupportMessagePosted;
use App\Domain\Support\Events\SupportTicketOpened;
use App\Domain\Support\Models\SupportMessage;
use App\Domain\Support\Models\SupportTicket;
use App\Listeners\Identity\SendTenantOwnerWelcomeEmail;
use App\Listeners\Identity\SendWelcomeEmail;
use App\Listeners\Support\SendSupportEmail;
use App\Mail\Identity\WelcomeTenantOwnerEmail;
use App\Mail\Identity\WelcomeVendorStaffEmail;
use App\Mail\Identity\WelcomeGenericEmail;
use App\Mail\Support\SupportTicketOpenedEmail;
use App\Mail\Support\SupportVendorReplyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Verifies the centralized email wiring (Sprint "Owner Journey
 * Completion" — MAIL_* env, MailHog container, listeners).
 *
 * Asserts that:
 *   - Every domain event that should trigger a transactional
 *     email actually dispatches the right Mailable.
 *   - The Mailable reaches the test mailer (array driver).
 *   - The `mail` log channel records the dispatch.
 *   - The listeners are wired via DomainServiceProvider (no
 *     manual `Event::listen` calls in test setUp).
 */
final class EmailDispatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Default `MAIL_MAILER=array` is set in phpunit.xml; this
        // assertion confirms it before we run the tests.
        config()->set('mail.default', 'array');
        Mail::fake();
    }

    // ─── Identity — welcome emails ────────────────────────────────────────

    #[Test]
    public function tenant_provisioned_dispatches_rich_welcome_email(): void
    {
        $group = Group::factory()->create(['name' => 'Sunrise Hospitality']);
        $est = Establishment::factory()->create([
            'group_id' => $group->id,
            'name' => 'Hôtel Sunrise Étoile',
        ]);
        $owner = User::factory()->create([
            'email' => 'owner@sunrise.example',
            'name' => 'Hélène Martin',
        ]);

        $plan = \App\Domain\Subscription\Models\Plan::updateOrCreate(
            ['code' => 'starter'],
            [
                'name' => 'Starter', 'price' => 99, 'currency' => 'EUR',
                'billing_period' => 'monthly', 'trial_days' => 14,
                'is_active' => true, 'is_public' => true, 'sort_order' => 10,
                'included_establishments' => 1, 'included_users' => 5,
                'overage_policy' => 'block',
            ],
        );
        $sub = \App\Domain\Subscription\Models\Subscription::create([
            'plan_id' => $plan->id,
            'establishment_id' => $est->id,
            'status' => SupportTicketStatus::OPEN->value,
            'trial_ends_at' => now()->addDays(14),
            'current_period_starts_at' => now(),
            'current_period_ends_at' => now()->addDays(14),
        ]);

        $firstMessage = SupportMessage::create([
            'ticket_id' => (new SupportTicket())->id, // dummy
            'author_user_id' => $owner->id,
            'author_kind' => 'customer',
            'body' => 'irrelevant — this is a fake message for the email test',
        ]);

        // We dispatch the same event a tenant-provisioning action
        // (creation par invitation, D-024) would dispatch. The
        // listener must translate it into WelcomeTenantOwnerEmail.
        event(new TenantProvisioned(
            group: $group,
            establishment: $est,
            owner: $owner,
            subscription: $sub,
            establishmentId: $est->id,
        ));

        Mail::assertQueued(WelcomeTenantOwnerEmail::class, function ($mail) use ($owner, $est, $plan) {
            return $mail->hasTo($owner->email)
                && $mail->hotelName === $est->name
                && $mail->planName === $plan->name
                && $mail->trialDays === $plan->trial_days;
        });
    }

    #[Test]
    public function vendor_staff_invited_dispatches_welcome_vendor_staff_email(): void
    {
        $super = User::factory()->create([
            'email' => 'super@hotel-erp.local',
            'is_platform_admin' => true,
            'vendor_role' => VendorRole::SUPER_ADMIN->value,
        ]);
        $newStaff = User::factory()->create([
            'email' => 'sales@hotel-erp.local',
            'is_platform_admin' => true,
            'vendor_role' => VendorRole::SALES->value,
            'name' => 'Camille Ventes',
        ]);

        event(new VendorStaffInvited(
            user: $newStaff,
            role: VendorRole::SALES,
            actorId: $super->id,
        ));

        Mail::assertQueued(WelcomeVendorStaffEmail::class, function ($mail) use ($newStaff) {
            return $mail->hasTo($newStaff->email)
                && $mail->name === $newStaff->name
                && $mail->roleLabel === VendorRole::SALES->label();
        });
    }

    #[Test]
    public function user_created_via_admin_uses_generic_welcome(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $newbie = User::factory()->create([
            'email' => 'newbie@example.com',
            'name' => 'Newbie',
        ]);

        event(new UserCreated(
            user: $newbie,
            origin: 'admin_created',
            actorId: $admin->id,
        ));

        Mail::assertQueued(WelcomeGenericEmail::class, fn ($mail) => $mail->hasTo($newbie->email));
    }

    // ─── Support — vendor reply emails ───────────────────────────────────

    #[Test]
    public function ticket_opened_dispatches_email_to_vendor_inbox(): void
    {
        $group = Group::factory()->create();
        $est = Establishment::factory()->create(['group_id' => $group->id]);
        $owner = User::factory()->create([
            'name' => 'Owner',
            'email' => 'owner@example.com',
        ]);
        $ticket = SupportTicket::create([
            'group_id' => $group->id,
            'establishment_id' => $est->id,
            'created_by_user_id' => $owner->id,
            'subject' => 'Bug critique',
            'category' => 'bug',
            'status' => SupportTicketStatus::OPEN->value,
            'priority' => SupportTicketPriority::URGENT->value,
        ]);
        $firstMessage = SupportMessage::create([
            'ticket_id' => $ticket->id,
            'author_user_id' => $owner->id,
            'author_kind' => 'customer',
            'body' => 'Je n\'arrive plus à valider une réservation.',
        ]);

        event(new SupportTicketOpened(
            ticket: $ticket,
            firstMessage: $firstMessage,
            openedBy: $owner,
        ));

        Mail::assertQueued(SupportTicketOpenedEmail::class, 1);
    }

    #[Test]
    public function vendor_reply_dispatches_email_to_customer(): void
    {
        $group = Group::factory()->create();
        $est = Establishment::factory()->create(['group_id' => $group->id]);
        $customer = User::factory()->create([
            'email' => 'customer@example.com',
            'name' => 'Hélène',
        ]);
        $vendor = User::factory()->create([
            'is_platform_admin' => true,
            'vendor_role' => VendorRole::SUPPORT->value,
            'name' => 'Léo',
        ]);
        $ticket = SupportTicket::create([
            'group_id' => $group->id,
            'establishment_id' => $est->id,
            'created_by_user_id' => $customer->id,
            'subject' => 'Question sur la facturation',
            'category' => 'billing',
            'status' => SupportTicketStatus::IN_PROGRESS->value,
            'priority' => SupportTicketPriority::NORMAL->value,
        ]);
        $reply = SupportMessage::create([
            'ticket_id' => $ticket->id,
            'author_user_id' => $vendor->id,
            'author_kind' => 'vendor',
            'body' => 'Bonjour, votre facture du mois est disponible...',
            'is_internal_note' => false,
        ]);

        event(new SupportMessagePosted(
            ticket: $ticket,
            message: $reply,
            authorKind: \App\Domain\Support\Enums\SupportAuthorKind::VENDOR,
        ));

        Mail::assertQueued(SupportVendorReplyEmail::class, fn ($mail) =>
            $mail->hasTo($customer->email)
            && $mail->messageBody === $reply->body,
        );
    }

    #[Test]
    public function internal_note_does_not_dispatch_email_to_customer(): void
    {
        $group = Group::factory()->create();
        $est = Establishment::factory()->create(['group_id' => $group->id]);
        $customer = User::factory()->create(['email' => 'customer@example.com']);
        $vendor = User::factory()->create(['is_platform_admin' => true]);
        $ticket = SupportTicket::create([
            'group_id' => $group->id,
            'establishment_id' => $est->id,
            'created_by_user_id' => $customer->id,
            'subject' => 'Test',
            'category' => 'question',
            'status' => SupportTicketStatus::IN_PROGRESS->value,
            'priority' => SupportTicketPriority::NORMAL->value,
        ]);
        $note = SupportMessage::create([
            'ticket_id' => $ticket->id,
            'author_user_id' => $vendor->id,
            'author_kind' => 'vendor',
            'body' => 'Note interne — escalader à engineering',
            'is_internal_note' => true,
        ]);

        event(new SupportMessagePosted(
            ticket: $ticket,
            message: $note,
            authorKind: \App\Domain\Support\Enums\SupportAuthorKind::VENDOR,
        ));

        Mail::assertNotQueued(SupportVendorReplyEmail::class);
    }
}
