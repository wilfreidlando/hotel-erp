<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Exceptions;

use RuntimeException;

/**
 * Thrown when a housekeeping task transition is requested that the
 * state machine disallows (e.g. `INSPECTED → IN_PROGRESS`).
 */
final class InvalidHousekeepingTransitionException extends RuntimeException
{
}
