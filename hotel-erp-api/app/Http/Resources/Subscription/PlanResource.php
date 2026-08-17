<?php

declare(strict_types=1);

namespace App\Http\Resources\Subscription;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domain\Subscription\Models\Plan
 */
final class PlanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status,
            'billing_period' => $this->billing_period,
            'price' => $this->price,
            'currency' => $this->currency,
            'included_notifications_per_period' => $this->included_notifications_per_period,
            'included_storage_bytes' => $this->included_storage_bytes,
            'included_users' => $this->included_users,
            'included_establishments' => $this->included_establishments,
            'overage_policy' => $this->overage_policy,
            'overage_unit_price' => $this->overage_unit_price,
            'features' => $this->features,
            'trial_days' => $this->trial_days,
            'is_public' => $this->is_public,
            'sort_order' => $this->sort_order,
        ];
    }
}
