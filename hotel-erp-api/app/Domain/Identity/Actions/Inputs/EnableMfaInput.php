<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

use App\Http\Requests\Api\V1\Identity\EnableMfaRequest;

/**
 * Input DTO for enabling MFA on a user account.
 */
final readonly class EnableMfaInput
{
    public function __construct(
        public string $user_id,
        public string $current_password,
        public string $actor_id,
    ) {}

    public static function fromRequest(EnableMfaRequest $request): self
    {
        return new self(
            user_id: (string) $request->user()->getAuthIdentifier(),
            current_password: (string) $request->validated('current_password'),
            actor_id: (string) $request->user()->getAuthIdentifier(),
        );
    }
}
