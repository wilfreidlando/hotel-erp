<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Rate\Models\DailyRate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON resource for a daily-rate override.
 *
 * @property DailyRate $resource
 */
final class DailyRateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $rate = $this->resource;

        return [
            'id' => $rate->id,
            'rate_plan_id' => $rate->rate_plan_id,
            'room_category_id' => $rate->room_category_id,
            'establishment_id' => $rate->establishment_id,
            'rate_date' => $rate->rate_date?->toDateString(),
            // Chantier 28 — M8-É8/ADR-0005 : même défaut que
            // RatePlanResource::base_rate, corrigé au passage.
            'price' => (string) $rate->price,
            'currency' => $rate->currency,
            'metadata' => $rate->metadata,
            'created_at' => $rate->created_at?->toIso8601String(),
            'updated_at' => $rate->updated_at?->toIso8601String(),
        ];
    }
}
