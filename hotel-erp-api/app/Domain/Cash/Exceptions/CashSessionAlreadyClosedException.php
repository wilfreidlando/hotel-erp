<?php

declare(strict_types=1);

namespace App\Domain\Cash\Exceptions;

use RuntimeException;

final class CashSessionAlreadyClosedException extends RuntimeException
{
    public static function forSession(string $sessionId): self
    {
        return new self("Cash session {$sessionId} is already closed.");
    }
}
