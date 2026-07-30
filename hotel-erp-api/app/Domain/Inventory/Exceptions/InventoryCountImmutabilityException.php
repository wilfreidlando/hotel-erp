<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Http\Errors\ErrorCode;
use RuntimeException;

class InventoryCountImmutabilityException extends RuntimeException
{
    public function __construct(string $currentStatus, string $attemptedAction)
    {
        parent::__construct(sprintf(
            'Cannot %s an inventory count in status %s.',
            $attemptedAction,
            $currentStatus,
        ));
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::INVENTORY_COUNT_IMMUTABLE;
    }
}
