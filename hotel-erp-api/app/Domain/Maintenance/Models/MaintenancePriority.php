<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Models;

/**
 * Vol.1 §Module 16 — Maintenance priority.
 *
 * Drives the SLA: URGENT must be picked up within 1h, HIGH within 4h,
 * NORMAL within 24h, LOW at the next scheduled visit.
 */
enum MaintenancePriority: string
{
    case LOW = 'LOW';
    case NORMAL = 'NORMAL';
    case HIGH = 'HIGH';
    case URGENT = 'URGENT';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Basse',
            self::NORMAL => 'Normale',
            self::HIGH => 'Haute',
            self::URGENT => 'Urgente',
        };
    }

    public function slaHours(): int
    {
        return match ($this) {
            self::URGENT => 1,
            self::HIGH => 4,
            self::NORMAL => 24,
            self::LOW => 72,
        };
    }
}
