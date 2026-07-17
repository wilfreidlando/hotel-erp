<?php

declare(strict_types=1);

namespace App\Http\Resources\Platform;

use App\Http\Resources\ApiResource;

/**
 * Wire format for the platform KPI dashboard.
 *
 * Mirrors `PlatformKpis` in the domain-types package.
 */
final class PlatformKpiResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var array<string, mixed> $kpis */
        $kpis = $this->resource;

        return [
            'active_tenants' => (int) $kpis['active_tenants'],
            'mrr_eur' => (string) $kpis['mrr_eur'],
            'arr_eur' => (string) $kpis['arr_eur'],
            'trial_conversions_30d' => (int) $kpis['trial_conversions_30d'],
            'establishments_count' => (int) $kpis['establishments_count'],
            'churn_rate_30d' => (float) $kpis['churn_rate_30d'],
            'subs_by_plan' => $kpis['subs_by_plan'],
            'as_of' => (string) $kpis['as_of'],
        ];
    }
}
