<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

use App\Http\Requests\Api\V1\Identity\MfaChallengeRequest;

final readonly class MfaChallengeInput
{
    public function __construct(
        public string $challenge_token,
        public string $code,
        public ?string $device_name,
        public ?string $ip_address,
        public ?string $user_agent,
    ) {}

    public static function fromRequest(MfaChallengeRequest $request): self
    {
        return new self(
            challenge_token: (string) $request->validated('challenge_token'),
            code: (string) $request->validated('code'),
            device_name: $request->validated('device_name'),
            ip_address: $request->ip(),
            user_agent: $request->userAgent(),
        );
    }
}
