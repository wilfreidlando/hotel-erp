<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

/**
 * Input DTO for `LogoutAction`. The user_id + optional session_id
 * allow the action to revoke either a single session or every
 * active session for that user.
 */
final readonly class LogoutInput
{
    public function __construct(
        public string $user_id,
        public ?string $session_id,
        public bool $revoke_all_sessions,
        public string $actor_id,
        public ?string $reason = null,
    ) {}
}
