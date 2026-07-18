<?php

declare(strict_types=1);

namespace App\Domain\Support\Exceptions;

use RuntimeException;

/** Thrown when a status transition is not in the allowed list
 *  for the current state. Translated to 409 by
 *  {@see \App\Exceptions\Handler}. */
final class InvalidStatusTransitionException extends RuntimeException
{
}
