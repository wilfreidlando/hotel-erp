<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

/**
 * Input DTO for `AcceptInvitationAction`. The action receives the
 * raw token (typically from the email link), the new user's
 * display name (the invitation may have suggested one), and the
 * chosen password.
 */
final readonly class AcceptInvitationInput
{
    public function __construct(
        public string $raw_token,
        public string $name,
        public string $password,
        public ?string $locale,
    ) {}
}
