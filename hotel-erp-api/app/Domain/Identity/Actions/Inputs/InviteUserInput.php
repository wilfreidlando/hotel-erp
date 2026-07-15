<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

use App\Http\Requests\Api\V1\Identity\InviteUserRequest;

/**
 * Transport DTO for `InviteUserAction`.
 *
 * Captures the email, the establishment to invite to, the role to
 * grant, optional name hint, locale, and TTL. The action generates
 * a one-time signed token, persists the invitation (with the
 * token's SHA-256 hash), and emits `UserInvited` so the queued
 * listener can send the email.
 */
final readonly class InviteUserInput
{
    public function __construct(
        public string $email,
        public ?string $name,
        public string $establishment_id,
        public string $role_id,
        public string $locale,
        public int $ttl_hours,
        public string $actor_id,
    ) {}

    public static function fromRequest(InviteUserRequest $request): self
    {
        $data = $request->validated();

        return new self(
            email: strtolower(trim((string) $data['email'])),
            name: $data['name'] ?? null,
            establishment_id: (string) $data['establishment_id'],
            role_id: (string) $data['role_id'],
            locale: $data['locale'] ?? 'fr',
            ttl_hours: (int) ($data['ttl_hours'] ?? 72),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
