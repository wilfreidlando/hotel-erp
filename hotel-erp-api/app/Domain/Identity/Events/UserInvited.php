<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\UserInvitation;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a user invitation is created. The raw token is
 * included once (and only once) so the queued listener that
 * sends the email has what it needs. Listeners MUST NOT log the
 * token.
 */
final class UserInvited extends DomainEvent
{
    public function __construct(
        public readonly UserInvitation $invitation,
        public readonly string $rawToken,
        public readonly string $acceptUrl,
        public readonly string $actorId,
        string $establishmentId = '') {
        parent::__construct($invitation->establishment_id ?? ($establishmentId ?? ''));
    }
}
