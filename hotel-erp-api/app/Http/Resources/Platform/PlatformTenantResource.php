<?php

declare(strict_types=1);

namespace App\Http\Resources\Platform;

use App\Http\Resources\ApiResource;
use App\Http\Resources\Subscription\PlanResource;

/**
 * Wire format for /api/v1/platform/tenants.
 *
 * Each row is an Establishment with its current subscription status
 * (best-effort) and the parent Group name.
 */
final class PlatformTenantResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var \App\Domain\Establishment\Models\Establishment $est */
        $est = $this->resource;

        $currentSub = $est->subscriptions
            ->whereIn('status', ['active', 'trial', 'past_due'])
            ->sortByDesc('current_period_starts_at')
            ->first();

        return [
            'id' => $est->id,
            'name' => $est->name,
            'legal_name' => $est->legal_name,
            'country_code' => $est->country_code,
            'timezone' => $est->timezone,
            'currency' => $est->currency,
            'star_rating' => $est->star_rating,
            'category' => $est->category,
            'status' => $est->status,
            'group_id' => $est->group_id,
            'group_name' => $est->group?->name,
            'subscription_status' => $currentSub?->status,
            'subscription_plan_code' => $currentSub?->plan?->code,
            'subscription_plan_name' => $currentSub?->plan?->name,
            'subscription_period_ends_at' => $currentSub?->current_period_ends_at?->toIso8601String(),
            'plan' => $currentSub?->plan
                ? new PlanResource($currentSub->plan)
                : null,
            'created_at' => $est->created_at?->toIso8601String(),
            'updated_at' => $est->updated_at?->toIso8601String(),
        ];
    }
}
