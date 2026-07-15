<?php

declare(strict_types=1);

namespace App\Domain\Identity\Exceptions;

use RuntimeException;

/**
 * Thrown when the MFA TOTP code provided by the user does not
 * match the persisted secret. Generic message — we never reveal
 * whether the secret exists, the code format, or timing info.
 */
final class InvalidMfaCodeException extends RuntimeException
{
}
