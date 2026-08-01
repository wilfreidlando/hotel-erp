<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Actions\Inputs\UpdateRoleThresholdInput;
use App\Domain\Configuration\Events\ConfigurationChanged;
use App\Domain\Configuration\Models\RoleThreshold;
use App\Domain\Support\BaseAction;

final class UpdateRoleThresholdAction extends BaseAction
{
    public function execute(RoleThreshold $threshold, UpdateRoleThresholdInput $input): RoleThreshold
    {
        return $this->transaction(function () use ($threshold, $input) {
            $data = array_filter([
                'role_code' => $input->role_code,
                'permission' => $input->permission,
                'resource_type' => $input->resource_type,
                'threshold_type' => $input->threshold_type,
                'threshold_value' => $input->threshold_value,
                'threshold_min' => $input->threshold_min,
                'currency' => $input->currency,
                'context' => $input->context,
                'approval_required_above' => $input->approval_required_above,
                'status' => $input->status,
                'conditions' => $input->conditions,
                'settings' => $input->settings,
            ], fn ($v) => $v !== null);

            $threshold->update($data);
            $threshold->refresh();

            $this->emit(new ConfigurationChanged(
                entityType: RoleThreshold::class,
                entityId: $threshold->id,
                action: 'updated',
                actorId: $input->actor_id,
                establishmentId: $threshold->establishment_id,
            ));

            return $threshold;
        });
    }
}
