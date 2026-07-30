<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Http\Errors\ErrorCode;
use RuntimeException;

class StockItemNotFoundInWarehouseException extends RuntimeException
{
    public function __construct(
        public readonly string $stockItemId,
        public readonly string $warehouseId,
    ) {
        parent::__construct(sprintf(
            'Stock item %s has no level entry in warehouse %s.',
            $stockItemId,
            $warehouseId,
        ));
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::STOCK_ITEM_NOT_FOUND_IN_WAREHOUSE;
    }
}
