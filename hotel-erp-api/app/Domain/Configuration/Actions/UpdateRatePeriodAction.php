<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Actions\Inputs\UpdateRatePeriodInput;
use App\Domain\Configuration\Events\ConfigurationChanged;
use App\Domain\Configuration\Models\RatePeriod;
use App\Domain\Support\BaseAction;

final class UpdateRatePeriodAction extends BaseAction
{
    public function execute(RatePeriod $ratePeriod, UpdateRatePeriodInput $input): RatePeriod
    {
        return $this->transaction(function () use ($ratePeriod, $input) {
            $data = array_filter([
                'name' => $input->name ?? $input->name_,
                'season' => $input->season,
                'start_date' => $input->start_date,
                'end_date' => $input->end_date,
                'priority' => $input->priority,
                'adjustment_percent' => $input->adjustment_percent,
                'is_override' => $input->is_override,
                'day_of_week_override' => $input->day_of_week_override,
                'status' => $input->status,
                'settings' => $input->settings,
            ], fn ($v) => $v !== null);

            $ratePeriod->update($data);
            $ratePeriod->refresh();

            $this->emit(new ConfigurationChanged(
                entityType: RatePeriod::class,
                entityId: $ratePeriod->id,
                action: 'updated',
                actorId: $input->actor_id,
                establishmentId: $ratePeriod->establishment_id,
            ));

            return $ratePeriod;
        });
    }
}
