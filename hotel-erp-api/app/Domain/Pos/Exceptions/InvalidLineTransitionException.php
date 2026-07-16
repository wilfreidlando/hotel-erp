<?php

declare(strict_types=1);

namespace App\Domain\Pos\Exceptions;

use RuntimeException;

final class InvalidLineTransitionException extends RuntimeException
{
    public function __construct(public readonly string $from, public readonly string $to)
    {
        parent::__construct(sprintf(
            'POS sale line cannot transition from "%s" to "%s".',
            $from,
            $to,
        ));
    }
}
