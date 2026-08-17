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

        // SA-É1 (D-007, SA-2) — la souscription est celle du GROUPE
        // propriétaire, pas de l'établissement (`$est->subscriptions`
        // référençait une relation qui n'a jamais existé sur
        // Establishment — trouvé en migrant ce champ).
        $currentSub = $est->group?->subscription;
        if ($currentSub !== null && ! in_array($currentSub->status, ['active', 'trialing', 'past_due'], true)) {
            $currentSub = null;
        }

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
            'validated_at' => $est->validated_at?->toIso8601String(),
            'rejected_at' => $est->rejected_at?->toIso8601String(),
            'rejection_reason' => $est->rejection_reason,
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
