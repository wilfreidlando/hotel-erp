<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Exceptions;

use App\Http\Errors\ErrorCode;
use RuntimeException;

class PurchaseOrderImmutableException extends RuntimeException
{
    public function __construct(string $currentStatus, string $attemptedAction)
    {
        parent::__construct(sprintf(
            'Cannot %s a purchase order in status %s.',
            $attemptedAction,
            $currentStatus,
        ));
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::PURCHASE_ORDER_IMMUTABLE;
    }
}
