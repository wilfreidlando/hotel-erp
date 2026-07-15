<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Exceptions;

use RuntimeException;

final class QuotaExceededException extends RuntimeException
{
    public function __construct(
        public readonly string $metric,
        public readonly int $used,
        public readonly int $included,
    ) {
        parent::__construct(sprintf(
            'Quota exceeded for metric "%s": used %d of %d included.',
            $metric, $used, $included,
        ));
    }
}
