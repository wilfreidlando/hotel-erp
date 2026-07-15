<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Actions\Inputs\CreateRatePeriodInput;
use App\Domain\Configuration\Events\RatePeriodCreated;
use App\Domain\Configuration\Models\RatePeriod;
use App\Domain\Support\BaseAction;

final class CreateRatePeriodAction extends BaseAction
{
    public function execute(CreateRatePeriodInput $input): RatePeriod
    {
        return $this->transaction(function () use ($input) {
            $ratePeriod = RatePeriod::create([
                'establishment_id' => $input->establishment_id,
                'name' => $input->name,
                'code' => $input->code,
                'season' => $input->season,
                'start_date' => $input->start_date,
                'end_date' => $input->end_date,
                'priority' => $input->priority,
                'adjustment_percent' => $input->adjustment_percent,
                'is_override' => $input->is_override,
                'day_of_week_override' => $input->day_of_week_override,
                'settings' => $input->settings,
                'status' => RatePeriod::STATUS_ACTIVE,
            ]);

            $this->emit(new RatePeriodCreated(
                ratePeriod: $ratePeriod,
                actorId: $input->actor_id,
            ));

            return $ratePeriod;
        });
    }
}
