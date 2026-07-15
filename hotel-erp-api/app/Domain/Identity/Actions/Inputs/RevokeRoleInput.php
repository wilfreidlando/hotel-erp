<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

/**
 * Input DTO for `RevokeRoleAction`. Soft-revokes the
 * `user_roles` row by setting `revoked_at`, `revoked_by`, and an
 * optional `revoked_reason`.
 */
final readonly class RevokeRoleInput
{
    public function __construct(
        public string $user_role_id,
        public string $actor_id,
        public ?string $reason = null,
    ) {}
}
