<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Billing\Models\CashSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property CashSession $resource
 */
final class CashSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'opened_by_user_id' => $this->resource->opened_by_user_id,
            'opened_at' => $this->resource->opened_at?->toIso8601String(),
            'opening_float' => (string) $this->resource->opening_float,
            'closing_theoretical' => $this->resource->closing_theoretical !== null ? (string) $this->resource->closing_theoretical : null,
            'closing_actual' => $this->resource->closing_actual !== null ? (string) $this->resource->closing_actual : null,
            'discrepancy' => $this->resource->discrepancy !== null ? (string) $this->resource->discrepancy : null,
            'status' => $this->resource->status,
            'closed_by_user_id' => $this->resource->closed_by_user_id,
            'closed_at' => $this->resource->closed_at?->toIso8601String(),
            'notes' => $this->resource->notes,
        ];
    }
}
