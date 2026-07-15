<?php

declare(strict_types=1);

namespace App\Http\Resources\Configuration;

use App\Domain\Configuration\Models\Tax;
use App\Http\Resources\ApiResource;

/**
 * @mixin Tax
 */
final class TaxResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var Tax $this */
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'name' => $this->name,
            'code' => $this->code,
            'type' => $this->type,
            'rate' => $this->rate,
            'min_amount' => $this->min_amount,
            'max_amount' => $this->max_amount,
            'applies_to' => $this->applies_to,
            'is_inclusive' => $this->is_inclusive,
            'status' => $this->status,
            'effective_from' => $this->effective_from?->toDateString(),
            'effective_until' => $this->effective_until?->toDateString(),
            'settings' => $this->settings,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
