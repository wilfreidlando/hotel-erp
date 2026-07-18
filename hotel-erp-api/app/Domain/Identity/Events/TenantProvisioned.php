<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\User;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a self-service signup successfully provisions a
 * new tenant. The event is intentionally verbose (carries the
 * Group + Establishment + User + Subscription) so that listeners
 * (welcome email, BI projection, audit log, Slack notification
 * for the vendor team) can act without re-querying the DB.
 *
 * Listeners (typical):
 *   - Send the "Welcome to Maison" email with the onboarding
 *     wizard link.
 *   - Push a "new_signup" event to the vendor's BI / Slack.
 *   - Persist an audit log entry tagged `origin=self_service`.
 *   - Schedule a follow-up email at trial midpoint (D+7) and
 *     trial end (D+trial_days-1).
 */
final class TenantProvisioned extends DomainEvent
{
    public function __construct(
        public readonly Group $group,
        public readonly Establishment $establishment,
        public readonly User $owner,
        public readonly Subscription $subscription,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
