<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Exceptions;

use RuntimeException;

/**
 * Raised when the establishment's guarantee policy requires a credit
 * card or deposit before the reservation can be CONFIRMED / CHECKED_IN
 * but none has been captured yet. Maps to HTTP 402 with the stable
 * code `INSUFFICIENT_GUARANTEE`.
 */
final class GuaranteeRequiredException extends RuntimeException
{
    public function __construct(
        public readonly string $guaranteeType,
        ?string $message = null,
    ) {
        parent::__construct($message ?? sprintf(
            "Guarantee of type '%s' is required to confirm this reservation.",
            $guaranteeType,
        ));
    }
}
