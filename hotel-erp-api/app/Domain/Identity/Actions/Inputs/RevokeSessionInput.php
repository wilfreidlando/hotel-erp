<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

/**
 * Input DTO for `RevokeSessionAction`. Soft-revokes a single
 * `user_sessions` row and deletes the underlying Sanctum token
 * (if any). Revoking the current session logs the user out.
 */
final readonly class RevokeSessionInput
{
    public function __construct(
        public string $session_id,
        public string $actor_id,
        public ?string $reason = null,
    ) {}
}
