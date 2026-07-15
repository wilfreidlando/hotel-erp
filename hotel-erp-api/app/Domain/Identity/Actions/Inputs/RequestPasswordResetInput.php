<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

/**
 * Input DTO for `RequestPasswordResetAction`. The user supplies
 * only their email; the response is always 200 (no account
 * enumeration). The action generates a signed token, stores its
 * hash in `password_reset_tokens`, and emits an event the queued
 * listener uses to send the email.
 */
final readonly class RequestPasswordResetInput
{
    public function __construct(
        public string $email,
        public string $locale,
        public ?string $ip_address,
    ) {}
}
