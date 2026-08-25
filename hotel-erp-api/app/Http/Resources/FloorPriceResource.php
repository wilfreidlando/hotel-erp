<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Rate\Models\FloorPrice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property FloorPrice $resource
 */
final class FloorPriceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $floor = $this->resource;

        return [
            'id' => $floor->id,
            'establishment_id' => $floor->establishment_id,
            'room_category_id' => $floor->room_category_id,
            'rate_period_id' => $floor->rate_period_id,
            'floor_price' => (string) $floor->floor_price,
            'currency' => $floor->currency,
            'created_at' => $floor->created_at?->toIso8601String(),
            'updated_at' => $floor->updated_at?->toIso8601String(),
        ];
    }
}
