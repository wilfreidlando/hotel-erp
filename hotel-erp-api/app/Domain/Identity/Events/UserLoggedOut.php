<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\User;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a user session is terminated (logout, or admin
 * forced revoke). Listeners MUST:
 *   - Mark the corresponding `user_sessions` row as revoked.
 *   - Delete the underlying Sanctum token(s) where applicable.
 */
final class UserLoggedOut extends DomainEvent
{
    public function __construct(
        public readonly User $user,
        public readonly ?string $sessionId,
        public readonly bool $revokedAllSessions,
        public readonly string $actorId,
        public readonly ?string $reason = null,
        string $establishmentId = '') {
        parent::__construct($establishmentId);
    }
}
