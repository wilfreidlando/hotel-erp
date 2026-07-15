<?php

declare(strict_types=1);

namespace App\Domain\Room\Models;

/**
 * The view from a room. Used to filter / rank rooms in the booking
 * engine ("sea view", "garden view", …).
 *
 * 15-year hotel manager vocabulary:
 *   - "vue mer" (sea) — premium, sold at a premium rate
 *   - "vue jardin" (garden) — calmer
 *   - "vue piscine" (pool) — family-friendly
 *   - "vue cour" (courtyard) — quieter, no view
 *   - "vue montagne" (mountain) — resort hotels
 */
enum ViewType: string
{
    case NONE = 'none';
    case SEA = 'sea';
    case GARDEN = 'garden';
    case POOL = 'pool';
    case CITY = 'city';
    case MOUNTAIN = 'mountain';
    case COURTYARD = 'courtyard';
}
