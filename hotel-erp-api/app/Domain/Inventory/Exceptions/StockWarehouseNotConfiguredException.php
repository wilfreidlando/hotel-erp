<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Http\Errors\ErrorCode;
use RuntimeException;

class StockWarehouseNotConfiguredException extends RuntimeException
{
    public function __construct(
        public readonly string $stockItemId,
        public readonly string $expectedKind,
    ) {
        parent::__construct(sprintf(
            'No warehouse of kind %s is configured for stock item %s.',
            $expectedKind,
            $stockItemId,
        ));
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::STOCK_WAREHOUSE_NOT_CONFIGURED;
    }
}
