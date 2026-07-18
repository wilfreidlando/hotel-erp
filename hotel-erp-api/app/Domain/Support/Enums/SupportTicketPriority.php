<?php

declare(strict_types=1);

namespace App\Domain\Support\Enums;

/**
 * Customer-assigned priority (Sprint 6B-3). The vendor team can
 * change it on the platform console.
 */
enum SupportTicketPriority: string
{
    case LOW = 'low';
    case NORMAL = 'normal';
    case HIGH = 'high';
    case URGENT = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Basse',
            self::NORMAL => 'Normale',
            self::HIGH => 'Haute',
            self::URGENT => 'Urgente',
        };
    }
}
