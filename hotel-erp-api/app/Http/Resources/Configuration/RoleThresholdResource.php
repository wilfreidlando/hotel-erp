<?php

declare(strict_types=1);

namespace App\Http\Resources\Configuration;

use App\Domain\Configuration\Models\RoleThreshold;
use App\Http\Resources\ApiResource;

/**
 * @mixin RoleThreshold
 */
final class RoleThresholdResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var RoleThreshold $this */
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'role_code' => $this->role_code,
            'permission' => $this->permission,
            'resource_type' => $this->resource_type,
            'threshold_type' => $this->threshold_type,
            'threshold_value' => $this->threshold_value,
            'threshold_min' => $this->threshold_min,
            'currency' => $this->currency,
            'context' => $this->context,
            'approval_required_above' => $this->approval_required_above,
            'status' => $this->status,
            'conditions' => $this->conditions,
            'settings' => $this->settings,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
