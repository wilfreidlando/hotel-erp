<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Http\Errors\ErrorCode;
use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(
        public readonly string $stockItemId,
        public readonly string $warehouseId,
        public readonly float $required,
        public readonly float $available,
    ) {
        parent::__construct(sprintf(
            'Insufficient stock for item %s in warehouse %s: required %.3f, available %.3f.',
            $stockItemId,
            $warehouseId,
            $required,
            $available,
        ));
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::INSUFFICIENT_STOCK;
    }
}
