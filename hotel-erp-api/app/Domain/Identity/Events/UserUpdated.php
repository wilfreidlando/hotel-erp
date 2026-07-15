<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\User;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a user profile is updated (name, locale, password,
 * MFA flag, etc.). Carries the diff so listeners can act on the
 * specific change.
 */
final class UserUpdated extends DomainEvent
{
    /**
     * @param array<string, mixed> $changes key=>['old'=>..,'new'=>..]
     */
    public function __construct(
        public readonly User $user,
        public readonly array $changes,
        public readonly string $actorId,
        string $establishmentId = '') {
        parent::__construct($establishmentId);
    }
}
