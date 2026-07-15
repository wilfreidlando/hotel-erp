<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Models\RatePeriod;
use App\Domain\Support\BaseAction;

final class DeleteRatePeriodAction extends BaseAction
{
    public function execute(RatePeriod $ratePeriod): void
    {
        $this->transaction(fn () => $ratePeriod->delete());
    }
}
