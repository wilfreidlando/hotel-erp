<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\User;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a user successfully resets their password using
 * the one-time token. Listeners:
 *   - Send a "password reset" confirmation email.
 *   - Audit log entry.
 */
final class PasswordResetCompleted extends DomainEvent
{
    public function __construct(
        public readonly User $user,
        string $establishmentId = ''
    ) {
        parent::__construct($establishmentId);
    }
}
