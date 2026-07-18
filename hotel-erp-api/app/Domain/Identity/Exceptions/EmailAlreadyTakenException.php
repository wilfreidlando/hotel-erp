<?php

declare(strict_types=1);

namespace App\Domain\Identity\Exceptions;

use RuntimeException;

/**
 * Thrown by {@see \App\Domain\Identity\Actions\SignupAction} when
 * the requested email already maps to an active user.
 *
 * Translated to HTTP 409 Conflict by
 * {@see \App\Exceptions\Handler::render()}.
 */
final class EmailAlreadyTakenException extends RuntimeException
{
}
