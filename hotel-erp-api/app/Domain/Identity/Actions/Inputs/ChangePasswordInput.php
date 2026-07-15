<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

use App\Http\Requests\Api\V1\Identity\ChangePasswordRequest;

/**
 * Input DTO for `ChangePasswordAction`. The user must provide
 * their current password and a new one. Admin-forced resets
 * (with `force=true`) skip the current-password check and the
 * caller is responsible for authorizing the reset.
 */
final readonly class ChangePasswordInput
{
    public function __construct(
        public string $user_id,
        public string $current_password,
        public string $new_password,
        public bool $force,
        public string $actor_id,
    ) {}

    public static function fromRequest(ChangePasswordRequest $request, string $userId): self
    {
        $data = $request->validated();

        return new self(
            user_id: $userId,
            current_password: (string) ($data['current_password'] ?? ''),
            new_password: (string) $data['new_password'],
            force: (bool) ($data['force'] ?? false),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
