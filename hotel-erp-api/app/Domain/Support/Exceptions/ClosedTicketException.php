<?php

declare(strict_types=1);

namespace App\Domain\Support\Exceptions;

use RuntimeException;

/** Thrown when a vendor (or customer) tries to reply to a closed
 *  ticket. Translated to 409 by {@see \App\Exceptions\Handler}. */
final class ClosedTicketException extends RuntimeException
{
}
