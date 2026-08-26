<?php

declare(strict_types=1);

namespace App\Domain\Pos\Exceptions;

use RuntimeException;

/**
 * Raised when a POS adjustment (DISCOUNT or COMP) exceeds the
 * establishment's configured threshold and the actor does not carry
 * the approval role.
 *
 * Surface as HTTP 422 by the controller layer (PR #5.2 closes M6-C4
 * / M19-12). The body includes enough context for the UI to surface a
 * manager-approval workflow: kind, threshold value/type, required
 * role.
 */
final class UnauthorizedManagerAdjustmentException extends RuntimeException
{
    public function __construct(
        public readonly string $adjustmentKind,
        public readonly float $thresholdValue,
        public readonly string $thresholdType,
        public readonly string $requiredRole,
    ) {
        parent::__construct(sprintf(
            'Adjustment %s exceeds the configured threshold (%.2f %s). A user with role "%s" must approve.',
            $adjustmentKind,
            $thresholdValue,
            $thresholdType,
            $requiredRole,
        ));
    }
}
