<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

use App\Http\Requests\Api\V1\Identity\CreateUserRequest;

/**
 * Transport DTO for `CreateUserAction`.
 *
 * Used by the admin endpoint to create a back-office user. The
 * caller (admin) supplies name, email, locale, is_platform_admin
 * and the optional temporary password. The action hashes the
 * password and emits `UserCreated`.
 */
final readonly class CreateUserInput
{
    public function __construct(
        public string $email,
        public string $name,
        public ?string $password,
        public string $locale,
        public bool $is_platform_admin,
        public bool $mfa_enabled,
        public string $actor_id,
    ) {}

    public static function fromRequest(CreateUserRequest $request): self
    {
        $data = $request->validated();

        return new self(
            email: strtolower(trim((string) $data['email'])),
            name: trim((string) $data['name']),
            password: $data['password'] ?? null,
            locale: $data['locale'] ?? 'fr',
            is_platform_admin: (bool) ($data['is_platform_admin'] ?? false),
            mfa_enabled: (bool) ($data['mfa_enabled'] ?? false),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
