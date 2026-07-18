<?php

declare(strict_types=1);

namespace App\Domain\Identity\Exceptions;

use RuntimeException;

/**
 * Thrown by {@see \App\Domain\Identity\Actions\SignupAction} when
 * the requested plan code does not resolve to an active, public
 * plan (e.g. legacy plan, internal plan, archived plan).
 *
 * Translated to HTTP 422 Unprocessable Entity by
 * {@see \App\Exceptions\Handler::render()}.
 */
final class InvalidSignupPlanException extends RuntimeException
{
}
