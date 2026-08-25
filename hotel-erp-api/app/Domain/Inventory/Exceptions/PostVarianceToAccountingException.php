<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use RuntimeException;

/**
 * Audit M34 Lot J — raised when pushing an inventory variance to the
 * accounting journal fails. The inventory transaction is *not*
 * rolled back; the variance is re-postable by the back-fill job.
 */
final class PostVarianceToAccountingException extends RuntimeException
{
    public function __construct(
        public readonly string $inventoryCountId,
        public readonly float $amount,
        string $reason,
    ) {
        parent::__construct(sprintf(
            "Failed to post inventory variance for count %s (amount %.2f): %s",
            $inventoryCountId,
            $amount,
            $reason,
        ));
    }
}