<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

use App\Http\Requests\Api\V1\Identity\SignupRequest;

/**
 * Input DTO for {@see \App\Domain\Identity\Actions\SignupAction}.
 *
 * Immutable value object carrying the validated payload the client
 * submitted on the public `/auth/signup` endpoint. Built from
 * {@see SignupRequest} via {@see fromRequest()}.
 *
 * The owner is asked for the bare minimum to bootstrap a tenant:
 *   - their own account (email + password + display name)
 *   - the hotel (legal name + country + default currency)
 *   - the plan they want to trial
 *
 * Everything else (timezone, departments, terminals, room
 * categories, physical rooms, rate plans, team invitations) is
 * handled by the post-signup onboarding wizard (Sprint 6B-1.1).
 */
final readonly class SignupInput
{
    public function __construct(
        public string $email,
        public string $password,
        public string $userName,
        public string $hotelName,
        public string $countryCode,
        public string $currency,
        public string $planCode,
        public ?string $locale,
        public ?string $ipAddress,
        public ?string $userAgent,
    ) {}

    public static function fromRequest(SignupRequest $request): self
    {
        $data = $request->validated();

        return new self(
            email: strtolower(trim((string) $data['email'])),
            password: (string) $data['password'],
            userName: trim((string) $data['name']),
            hotelName: trim((string) $data['hotel_name']),
            countryCode: strtoupper((string) $data['country_code']),
            currency: strtoupper((string) ($data['currency'] ?? '')),
            planCode: (string) $data['plan_code'],
            locale: $data['locale'] ?? 'fr',
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );
    }
}
