<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserInvitation;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a pending invitation is accepted. The user is
 * either freshly created or re-activated, and a UserRole row has
 * been persisted.
 *
 * Listeners (typical):
 *   - Send a "Welcome" email with onboarding links.
 *   - Audit log entry.
 *   - Notify the inviter.
 */
final class UserInvitationAccepted extends DomainEvent
{
    public function __construct(
        public readonly UserInvitation $invitation,
        public readonly User $user,
        public readonly UserRole $userRole,
        string $establishmentId = ''
    ) {
        parent::__construct($invitation->establishment_id ?? '');
    }
}
