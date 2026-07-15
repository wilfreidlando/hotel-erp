<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\User;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a user successfully confirms their MFA setup
 * (entered a valid TOTP code that matched the freshly-issued
 * secret). mfa_enabled is now true.
 */
final class MfaSetupVerified extends DomainEvent
{
    public function __construct(
        public readonly User $user,
        public readonly string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
