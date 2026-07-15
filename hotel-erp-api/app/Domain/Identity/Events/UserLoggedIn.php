<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\User;
use App\Domain\Support\DomainEvent;

/**
 * Emitted on successful authentication. Listeners (typical):
 *   - Persist a `user_sessions` row (if not already done in the
 *     LoginAction itself).
 *   - Audit log entry.
 *   - Notify the user of a new device login.
 */
final class UserLoggedIn extends DomainEvent
{
    public function __construct(
        public readonly User $user,
        public readonly ?string $sessionId,
        public readonly ?string $ipAddress,
        public readonly ?string $userAgent,
        string $establishmentId = '') {
        parent::__construct($establishmentId);
    }
}
