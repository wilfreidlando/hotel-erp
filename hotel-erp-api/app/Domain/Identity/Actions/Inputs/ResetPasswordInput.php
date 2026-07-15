<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

/**
 * Input DTO for `ResetPasswordAction`. The user supplies the
 * one-time token (from the email link) and a new password. The
 * action looks up the hashed token, validates it, and updates the
 * password. All other sessions for that user are revoked.
 */
final readonly class ResetPasswordInput
{
    public function __construct(
        public string $raw_token,
        public string $email,
        public string $new_password,
    ) {}
}
