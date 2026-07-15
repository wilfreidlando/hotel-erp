<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\UserRole;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a user is granted a role on an establishment
 * (initial invite accept, or admin assignment). Listeners:
 *   - Notify the user.
 *   - Audit log entry.
 */
final class RoleAssigned extends DomainEvent
{
    public function __construct(
        public readonly UserRole $userRole,
        public readonly string $actorId,
        string $establishmentId = ''
    ) {
        parent::__construct($userRole->establishment_id ?? $actorId);
    }
}
