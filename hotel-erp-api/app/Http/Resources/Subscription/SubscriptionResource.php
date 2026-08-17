<?php

declare(strict_types=1);

namespace App\Http\Resources\Subscription;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domain\Subscription\Models\Subscription
 */
final class SubscriptionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'plan_id' => $this->plan_id,
            'group_id' => $this->group_id,
            'status' => $this->status,
            'trial_ends_at' => $this->trial_ends_at?->toIso8601String(),
            'current_period_starts_at' => $this->current_period_starts_at?->toIso8601String(),
            'current_period_ends_at' => $this->current_period_ends_at?->toIso8601String(),
            'suspended_at' => $this->suspended_at?->toIso8601String(),
            'suspension_reason' => $this->suspension_reason,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'pending_plan_id' => $this->pending_plan_id,
            'pending_change_at' => $this->pending_change_at?->toIso8601String(),
            'plan' => $this->whenLoaded('plan', fn () => new PlanResource($this->plan)),
            'pending_plan' => $this->whenLoaded('pendingPlan', fn () => $this->pendingPlan ? new PlanResource($this->pendingPlan) : null),
            'group_name' => $this->whenLoaded('group', fn () => $this->group?->name),
        ];
    }
}
