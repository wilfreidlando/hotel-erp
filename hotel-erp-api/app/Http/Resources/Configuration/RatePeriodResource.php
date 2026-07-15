<?php

declare(strict_types=1);

namespace App\Http\Resources\Configuration;

use App\Domain\Configuration\Models\RatePeriod;
use App\Http\Resources\ApiResource;

/**
 * @mixin RatePeriod
 */
final class RatePeriodResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var RatePeriod $this */
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'name' => $this->name,
            'code' => $this->code,
            'season' => $this->season,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'priority' => $this->priority,
            'adjustment_percent' => $this->adjustment_percent,
            'is_override' => $this->is_override,
            'status' => $this->status,
            'day_of_week_override' => $this->day_of_week_override,
            'settings' => $this->settings,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
