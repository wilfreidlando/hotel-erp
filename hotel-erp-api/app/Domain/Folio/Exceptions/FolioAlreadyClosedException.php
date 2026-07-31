<?php

declare(strict_types=1);

namespace App\Domain\Folio\Exceptions;

use RuntimeException;

final class FolioAlreadyClosedException extends RuntimeException
{
    public static function forFolio(string $folioId): self
    {
        return new self("Folio {$folioId} is already closed.");
    }
}