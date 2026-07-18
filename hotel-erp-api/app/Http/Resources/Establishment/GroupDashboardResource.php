<?php

declare(strict_types=1);

namespace App\Http\Resources\Establishment;

use App\Http\Resources\ApiResource;

/**
 * Shape returned by `GET /api/v1/groups/{id}/dashboard`.
 * Plain transformer — the action already pre-aggregates the data
 * and the controller hands it a flat array.
 */
final class GroupDashboardResource extends ApiResource
{
    public function toArray($request): array
    {
        return [
            'group_id' => $this->resource['group_id'] ?? null,
            'group_name' => $this->resource['group_name'] ?? null,
            'as_of' => $this->resource['as_of'] ?? null,
            'establishments' => $this->resource['establishments'] ?? [],
            'totals' => $this->resource['totals'] ?? [],
        ];
    }
}
