<?php

declare(strict_types=1);

namespace App\Domain\Cash\Exceptions;

use RuntimeException;

/**
 * Raised when a cash-session closure carries a discrepancy beyond the
 * tenant's configured `RoleThreshold` and the actor does not carry
 * the approval role.
 *
 * Surface as HTTP 422 by the controller layer (PR #4.1 closes M31-3
 * / M6-C4 for the cash path). The body includes enough context for the
 * UI to surface a manager-approval workflow: discrepancy, threshold,
 * required role.
 */
final class UnauthorizedCashSessionClosureException extends RuntimeException
{
    public function __construct(
        public readonly float $discrepancy,
        public readonly float $thresholdValue,
        public readonly string $requiredRole,
    ) {
        parent::__construct(sprintf(
            'Cash discrepancy (%.2f) exceeds the configured threshold (%.2f). A user with role "%s" must approve the closure.',
            $discrepancy,
            $thresholdValue,
            $requiredRole,
        ));
    }

    public static function forDiscrepancy(float $discrepancy, float $thresholdValue, string $requiredRole): self
    {
        return new self($discrepancy, $thresholdValue, $requiredRole);
    }
}
