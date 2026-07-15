<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

/**
 * Input DTO for `DeleteUserAction`. The action supports both
 * soft and hard delete. Hard delete is reserved for RGPD
 * compliance (right to be forgotten) and bypasses the soft-delete
 * guard.
 */
final readonly class DeleteUserInput
{
    public function __construct(
        public string $user_id,
        public string $actor_id,
        public bool $hard_delete = false,
    ) {}
}
