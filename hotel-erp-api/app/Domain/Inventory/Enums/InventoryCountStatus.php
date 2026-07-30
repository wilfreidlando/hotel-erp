<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Enums;

/**
 * Inventory count session lifecycle.
 *
 * State machine:
 *   DRAFT → IN_PROGRESS → AWAITING_VALIDATION → VALIDATED
 *                                  ↓
 *                              CANCELLED (any state before VALIDATED)
 */
enum InventoryCountStatus: string
{
    case DRAFT = 'DRAFT';
    case IN_PROGRESS = 'IN_PROGRESS';
    case AWAITING_VALIDATION = 'AWAITING_VALIDATION';
    case VALIDATED = 'VALIDATED';
    case CANCELLED = 'CANCELLED';

    public function isTerminal(): bool
    {
        return in_array($this, [self::VALIDATED, self::CANCELLED], true);
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::DRAFT => in_array($next, [self::IN_PROGRESS, self::CANCELLED], true),
            self::IN_PROGRESS => in_array($next, [self::AWAITING_VALIDATION, self::CANCELLED], true),
            self::AWAITING_VALIDATION => in_array($next, [self::VALIDATED, self::IN_PROGRESS, self::CANCELLED], true),
            self::VALIDATED, self::CANCELLED => false,
        };
    }
}
