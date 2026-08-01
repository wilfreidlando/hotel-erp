<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Actions\Inputs\CreateRoleThresholdInput;
use App\Domain\Configuration\Events\ConfigurationChanged;
use App\Domain\Configuration\Models\RoleThreshold;
use App\Domain\Support\BaseAction;

final class CreateRoleThresholdAction extends BaseAction
{
    public function execute(CreateRoleThresholdInput $input): RoleThreshold
    {
        return $this->transaction(function () use ($input) {
            $threshold = RoleThreshold::create([
                'establishment_id' => $input->establishment_id,
                'role_code' => $input->role_code,
                'permission' => $input->permission,
                'resource_type' => $input->resource_type,
                'threshold_type' => $input->threshold_type,
                'threshold_value' => $input->threshold_value,
                'threshold_min' => $input->threshold_min,
                'currency' => $input->currency,
                'context' => $input->context,
                'approval_required_above' => $input->approval_required_above,
                'conditions' => $input->conditions,
                'settings' => $input->settings,
                'status' => RoleThreshold::STATUS_ACTIVE,
            ]);

            $this->emit(new ConfigurationChanged(
                entityType: RoleThreshold::class,
                entityId: $threshold->id,
                action: 'created',
                actorId: $input->actor_id,
                establishmentId: $input->establishment_id,
            ));

            return $threshold;
        });
    }
}
