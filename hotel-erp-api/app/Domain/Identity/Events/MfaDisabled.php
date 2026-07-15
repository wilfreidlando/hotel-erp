<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\User;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when MFA is disabled on a user account. Listeners (typical):
 *   - Audit log entry.
 *   - Notify the user via email ("MFA was disabled on your account").
 */
final class MfaDisabled extends DomainEvent
{
    public function __construct(
        public readonly User $user,
        public readonly string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
