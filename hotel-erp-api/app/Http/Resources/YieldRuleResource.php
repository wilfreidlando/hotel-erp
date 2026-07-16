<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Rate\Models\YieldRule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property YieldRule $resource
 */
final class YieldRuleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'name' => $this->resource->name,
            'room_category_ids' => $this->resource->room_category_ids,
            'condition' => [
                'kind' => $this->resource->condition_kind,
                'threshold' => (string) $this->resource->condition_threshold,
            ],
            'adjustment' => [
                'kind' => $this->resource->adjustment_kind,
                'value' => (string) $this->resource->adjustment_value,
            ],
            'priority' => (int) $this->resource->priority,
            'is_active' => (bool) $this->resource->is_active,
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
