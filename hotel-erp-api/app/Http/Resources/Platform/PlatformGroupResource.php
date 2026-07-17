<?php

declare(strict_types=1);

namespace App\Http\Resources\Platform;

use App\Http\Resources\ApiResource;

/**
 * Wire format for /api/v1/platform/groups.
 *
 * Aggregated view: each Group has a count of Establishments and a
 * "primary" subscription (= the most-recently-started active one).
 */
final class PlatformGroupResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var array<string, mixed> $g */
        $g = $this->resource;

        return [
            'id' => (string) $g['id'],
            'name' => (string) $g['name'],
            'legal_name' => $g['legal_name'] ?? null,
            'tax_id' => $g['tax_id'] ?? null,
            'country_code' => $g['country_code'] ?? null,
            'status' => (string) $g['status'],
            'establishments_count' => (int) $g['establishments_count'],
            'mrr_eur' => (string) $g['mrr_eur'],
            'primary_plan_code' => $g['primary_plan_code'] ?? null,
            'primary_plan_name' => $g['primary_plan_name'] ?? null,
            'primary_subscription_status' => $g['primary_subscription_status'] ?? null,
            'primary_subscription_ends_at' => $g['primary_subscription_ends_at'] ?? null,
            'created_at' => (string) $g['created_at'],
            'updated_at' => (string) $g['updated_at'],
        ];
    }
}
