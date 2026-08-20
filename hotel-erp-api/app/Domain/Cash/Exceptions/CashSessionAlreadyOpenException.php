<?php

declare(strict_types=1);

namespace App\Domain\Cash\Exceptions;

use RuntimeException;

final class CashSessionAlreadyOpenException extends RuntimeException
{
    public static function forEstablishment(string $establishmentId): self
    {
        return new self("A cash session is already open for establishment {$establishmentId}. Close it first.");
    }
}
