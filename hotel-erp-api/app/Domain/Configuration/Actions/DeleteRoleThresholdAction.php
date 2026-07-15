<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Models\RoleThreshold;
use App\Domain\Support\BaseAction;

final class DeleteRoleThresholdAction extends BaseAction
{
    public function execute(RoleThreshold $threshold): void
    {
        $this->transaction(fn () => $threshold->delete());
    }
}
