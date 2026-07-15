<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Support\DomainEvent;

/**
 * Emitted when a user is soft-deleted (or hard-deleted for RGPD).
 *
 * Listeners (typical):
 *   - Revoke all active sessions (the Sanctum tokens).
 *   - Revoke all `user_roles` rows.
 *   - Notify the platform / group admin.
 *   - Trigger a data-export job (right-to-data-portability).
 */
final class UserDeleted extends DomainEvent
{
    public function __construct(
        public readonly string $userId,
        public readonly string $actorId,
        public readonly ?string $email,
        public readonly bool $hardDelete,
        string $establishmentId = '') {
        parent::__construct($establishmentId);
    }
}
