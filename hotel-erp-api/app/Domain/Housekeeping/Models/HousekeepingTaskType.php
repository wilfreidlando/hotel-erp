<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Models;

/**
 * Vol.1 §Module 15 — Housekeeping task type.
 *
 * Different task types trigger different default actual-minutes targets
 * and may require different products. Today the value is informational;
 * the calculation engine lives in a future sprint.
 */
enum HousekeepingTaskType: string
{
    case STANDARD_CLEAN = 'STANDARD_CLEAN';
    case TURNOVER_CLEAN = 'TURNOVER_CLEAN';
    case DEEP_CLEAN = 'DEEP_CLEAN';
    case INSPECTION = 'INSPECTION';
    case TOUCH_UP = 'TOUCH_UP';

    public function label(): string
    {
        return match ($this) {
            self::STANDARD_CLEAN => 'Standard',
            self::TURNOVER_CLEAN => 'Recouche (turnover)',
            self::DEEP_CLEAN => 'Grand nettoyage',
            self::INSPECTION => 'Inspection',
            self::TOUCH_UP => 'Retouche',
        };
    }
}
