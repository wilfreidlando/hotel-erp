<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\User;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a new user is created and persisted.
 *
 * Listeners (typical, all queued):
 *   - Send a "Welcome" email with the temporary password or
 *     invitation link.
 *   - Audit log entry (handled by the AuditTrailObserver on the
 *     model, but the event lets us add cross-cutting listeners).
 *   - Notification to the inviting admin.
 */
final class UserCreated extends DomainEvent
{
    public function __construct(
        public readonly User $user,
        public readonly string $actorId,
        string $establishmentId = '') {
        parent::__construct($establishmentId);
    }
}
