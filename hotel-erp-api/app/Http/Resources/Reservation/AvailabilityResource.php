<?php

declare(strict_types=1);

namespace App\Http\Resources\Reservation;

use App\Http\Resources\ApiResource;

/**
 * Wraps the output of the availability endpoint.
 *
 * Shape:
 *   {
 *     "data": [
 *       { "room_category_id": "...", "room_category_name": "...",
 *         "total_rooms": 24, "sold": 18, "available": 6 }
 *     ]
 *   }
 */
final class AvailabilityResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var array<string,mixed> $this */
        return $this->resource;
    }
}
