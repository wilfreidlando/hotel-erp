<?php

declare(strict_types=1);

namespace App\Domain\Identity\Exceptions;

use RuntimeException;

/**
 * Thrown when a user attempts to disable MFA without providing a
 * valid current password.
 */
final class InvalidCredentialsException extends RuntimeException
{
}
