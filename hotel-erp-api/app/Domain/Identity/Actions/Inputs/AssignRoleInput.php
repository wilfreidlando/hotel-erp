<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

use App\Http\Requests\Api\V1\Identity\AssignRoleRequest;

/**
 * Input DTO for `AssignRoleAction`. Captures the target user, the
 * role to grant, the establishment scope, optional department
 * scope, and an optional expiry.
 */
final readonly class AssignRoleInput
{
    public function __construct(
        public string $user_id,
        public string $role_id,
        public string $establishment_id,
        public ?string $department_id,
        public ?string $expires_at,
        public ?array $metadata,
        public string $actor_id,
    ) {}

    public static function fromRequest(AssignRoleRequest $request): self
    {
        $data = $request->validated();

        return new self(
            user_id: (string) $data['user_id'],
            role_id: (string) $data['role_id'],
            establishment_id: (string) $data['establishment_id'],
            department_id: $data['department_id'] ?? null,
            expires_at: $data['expires_at'] ?? null,
            metadata: $data['metadata'] ?? null,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
