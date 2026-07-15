<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\User;
use App\Domain\Support\DomainEvent;

/**
 * Emitted after a user requests a password reset. Carries the
 * raw, one-time token so the queued listener can build the
 * reset URL and email it.
 *
 * The token is hashed (SHA-256) before being stored in
 * `password_reset_tokens`. Listeners MUST NOT log it.
 */
final class PasswordResetRequested extends DomainEvent
{
    public function __construct(
        public readonly User $user,
        public readonly string $rawToken,
        public readonly string $resetUrl,
        public readonly string $locale,
        string $establishmentId = ''
    ) {
        parent::__construct($establishmentId);
    }
}
