<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Http\Errors\ErrorCode;
use RuntimeException;

/**
 * ADR-0027 §3 — Transfers between warehouses of different kinds
 * are forbidden (BAR ↔ KITCHEN segregation rule).
 */
class StockTransferKindViolationException extends RuntimeException
{
    public function __construct(
        public readonly string $sourceKind,
        public readonly string $targetKind,
    ) {
        parent::__construct(sprintf(
            'Transfer forbidden: cannot move stock between %s and %s warehouses.',
            $sourceKind,
            $targetKind,
        ));
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::STOCK_TRANSFER_KIND_VIOLATION;
    }
}
