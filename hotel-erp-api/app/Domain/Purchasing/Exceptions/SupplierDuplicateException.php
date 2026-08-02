<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Exceptions;

use App\Http\Errors\ErrorCode;
use RuntimeException;

class SupplierDuplicateException extends RuntimeException
{
    public function __construct(public readonly string $supplierCode)
    {
        parent::__construct("Supplier code '{$supplierCode}' already exists in this establishment.");
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::SUPPLIER_DUPLICATE;
    }
}
