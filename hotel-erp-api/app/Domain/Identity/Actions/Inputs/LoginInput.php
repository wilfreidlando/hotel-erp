<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

use App\Http\Requests\Api\V1\Identity\LoginRequest;

/**
 * Input DTO for `LoginAction`. The action takes a sanitized
 * email + cleartext password, looks up the user, verifies the
 * password (delegating to the User model), and issues a Sanctum
 * token. Optional device_name / establishment_id for
 * session-tracking.
 */
final readonly class LoginInput
{
    public function __construct(
        public string $email,
        public string $password,
        public ?string $device_name,
        public ?string $establishment_id,
        public ?string $ip_address,
        public ?string $user_agent,
    ) {}

    public static function fromRequest(LoginRequest $request): self
    {
        $data = $request->validated();

        return new self(
            email: strtolower(trim((string) $data['email'])),
            password: (string) $data['password'],
            device_name: $data['device_name'] ?? null,
            establishment_id: $data['establishment_id']
                ?? $request->header('X-Establishment-Id'),
            ip_address: $request->ip(),
            user_agent: $request->userAgent(),
        );
    }
}
