<?php

declare(strict_types=1);

namespace App\Domain\Guest\Exceptions;

use RuntimeException;

final class InvalidCorrespondenceStatusException extends RuntimeException
{
    public function __construct(
        public readonly string $clusterId,
        public readonly string $currentStatus,
        public readonly string $requiredStatus,
    ) {
        parent::__construct(sprintf(
            "Correspondence cluster '%s' is '%s', not '%s' — this transition is not allowed.",
            $clusterId,
            $currentStatus,
            $requiredStatus,
        ));
    }
}
