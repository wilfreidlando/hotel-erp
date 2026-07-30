<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Exceptions;

use App\Http\Errors\ErrorCode;
use RuntimeException;

class ThreeWayMatchFailedException extends RuntimeException
{
    public function __construct(
        public readonly string $invoiceId,
        public readonly array $variances,
    ) {
        parent::__construct(sprintf(
            '3-way match failed for invoice %s: %s',
            $invoiceId,
            json_encode($variances, JSON_THROW_ON_ERROR),
        ));
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::THREE_WAY_MATCH_FAILED;
    }
}
