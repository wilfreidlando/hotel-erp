<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\User;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a brand-new user is created (signup, invitation
 * accept, etc.). Listeners (typical):
 *   - Send the "Welcome" email (or invite-accept confirmation).
 *   - Audit log entry.
 *   - Trigger the CRM lifecycle (vendor's sales pipeline).
 */
final class UserCreated extends DomainEvent
{
    public function __construct(
        public readonly User $user,
        public readonly string $origin,
        public readonly ?string $actorId = null,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
