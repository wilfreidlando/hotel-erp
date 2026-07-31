<?php

declare(strict_types=1);

namespace App\Domain\Folio\Exceptions;

use RuntimeException;

final class FolioNotBalancedException extends RuntimeException
{
    public static function forFolio(string $folioId, int $balanceCents, string $currency): self
    {
        return new self(sprintf(
            'Folio %s cannot be closed: balance is %s %s (must be zero).',
            $folioId,
            number_format($balanceCents / 100, 2, '.', ' '),
            $currency,
        ));
    }
}