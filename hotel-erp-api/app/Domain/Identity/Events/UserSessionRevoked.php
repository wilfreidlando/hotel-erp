<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\UserSession;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a user session is explicitly revoked (admin
 * action, "Sign out other devices", or token rotation). Listeners:
 *   - Delete the underlying Sanctum personal access token.
 *   - Audit log entry.
 */
final class UserSessionRevoked extends DomainEvent
{
    public function __construct(
        public readonly UserSession $session,
        public readonly string $actorId,
        public readonly ?string $reason = null) {
        parent::__construct($session->establishment_id ?? $actorId);
    }
}
