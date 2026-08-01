<?php

declare(strict_types=1);

namespace App\Domain\Complaint\Enums;

/**
 * Severity of a complaint — drives the SLA timer.
 *
 *   LOW      : 7 days
 *   MEDIUM   : 3 days
 *   HIGH     : 24 hours
 *   CRITICAL : 4 hours
 */
enum ComplaintSeverity: string
{
    case LOW = 'LOW';
    case MEDIUM = 'MEDIUM';
    case HIGH = 'HIGH';
    case CRITICAL = 'CRITICAL';

    public function slaHours(): int
    {
        return match ($this) {
            self::LOW => 24 * 7,
            self::MEDIUM => 24 * 3,
            self::HIGH => 24,
            self::CRITICAL => 4,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Faible',
            self::MEDIUM => 'Moyenne',
            self::HIGH => 'Haute',
            self::CRITICAL => 'Critique',
        };
    }
}