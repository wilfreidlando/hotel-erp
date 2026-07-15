<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\UserRole;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a user_role is revoked (soft-revoke; row kept for
 * audit). Listeners:
 *   - Notify the user.
 *   - Audit log entry.
 *   - Optionally revoke sessions the user opened while holding
 *     the role.
 */
final class RoleRevoked extends DomainEvent
{
    public function __construct(
        public readonly UserRole $userRole,
        public readonly string $actorId,
        public readonly ?string $reason = null) {
        parent::__construct($userRole->establishment_id ?? $actorId);
    }
}
