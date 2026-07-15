<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Exceptions;

use RuntimeException;

/**
 * Thrown when a maintenance ticket transition is rejected.
 */
final class InvalidMaintenanceTicketTransitionException extends RuntimeException
{
}
