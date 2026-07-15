<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

use App\Http\Requests\Api\V1\Identity\UpdateUserRequest;

/**
 * Transport DTO for `UpdateUserAction`. All fields are nullable
 * — only the ones present in the validated payload are applied
 * (the action is a PATCH).
 */
final readonly class UpdateUserInput
{
    public function __construct(
        public ?string $name,
        public ?string $email,
        public ?string $locale,
        public ?bool $is_platform_admin,
        public ?bool $mfa_enabled,
        public string $actor_id,
    ) {}

    public static function fromRequest(UpdateUserRequest $request): self
    {
        $data = $request->validated();

        return new self(
            name: array_key_exists('name', $data) ? $data['name'] : null,
            email: array_key_exists('email', $data) ? strtolower(trim((string) $data['email'])) : null,
            locale: array_key_exists('locale', $data) ? $data['locale'] : null,
            is_platform_admin: array_key_exists('is_platform_admin', $data) ? (bool) $data['is_platform_admin'] : null,
            mfa_enabled: array_key_exists('mfa_enabled', $data) ? (bool) $data['mfa_enabled'] : null,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
