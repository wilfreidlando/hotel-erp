<?php

declare(strict_types=1);

namespace App\Http\Resources\Group;

use App\Domain\Guest\Models\GuestCorrespondenceCluster;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property GuestCorrespondenceCluster $resource
 */
final class GuestCorrespondenceClusterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'status' => $this->resource->status,
            'matched_on' => $this->resource->matched_on,
            'proposed_at' => $this->resource->proposed_at?->toIso8601String(),
            'validated_by_user_id' => $this->resource->validated_by_user_id,
            'validated_at' => $this->resource->validated_at?->toIso8601String(),
            'members' => $this->resource->relationLoaded('members')
                ? $this->resource->members->map(fn ($m) => [
                    'id' => $m->id,
                    'guest_id' => $m->guest_id,
                    'establishment_id' => $m->establishment_id,
                    'establishment_name' => $m->establishment?->name,
                    'guest_name' => $m->guest?->fullName(),
                    'guest_email' => $m->guest?->email,
                    'guest_phone' => $m->guest?->phone,
                ])->all()
                : [],
        ];
    }
}
