<?php

declare(strict_types=1);

namespace App\Domain\Room\Models;

/**
 * Smoking policy for a room.
 *
 * 15-year hotel manager vocabulary:
 *   - non_smoking : 100% non-smoking, violation = fine + cleaning fee
 *   - smoking     : smoking allowed (rare in modern hotels)
 *   - designated  : smoking allowed on balcony only
 */
enum SmokingPolicy: string
{
    case NON_SMOKING = 'non_smoking';
    case SMOKING = 'smoking';
    case DESIGNATED = 'designated';
}
