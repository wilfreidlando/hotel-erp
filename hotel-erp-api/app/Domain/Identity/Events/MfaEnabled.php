<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\User;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when MFA setup starts (secret generated and persisted on
 * the user row). mfa_enabled is still false at this point — the
 * caller must complete VerifyMfaSetupAction to flip it to true.
 *
 * `rotated` is true when the user re-enrolls; in that case the
 * previous secret is replaced.
 */
final class MfaEnabled extends DomainEvent
{
    public function __construct(
        public readonly User $user,
        public readonly string $actorId,
        public readonly bool $rotated,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
