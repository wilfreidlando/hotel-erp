<?php

declare(strict_types=1);

namespace App\Support\Integration\Exceptions;

use Exception;

/**
 * Thrown when a connection test or API call to a third-party integration fails.
 */
class ConnectionFailedException extends Exception
{
    public function __construct(
        public readonly string $details,
        public readonly ?int $httpCode = null,
    ) {
        parent::__construct($details);
    }

    public function getHttpCode(): ?int
    {
        return $this->httpCode;
    }
}
