<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Rate\Actions\Inputs\SetDailyRateInput;
use App\Domain\Rate\Events\DailyRateSet;
use App\Domain\Rate\Exceptions\RatePlanNotFoundException;
use App\Domain\Rate\Models\DailyRate;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\Support\BaseAction;

/**
 * Module 8 — Set (upsert) a per-day price override for a
 * (rate_plan, room_category, date) tuple.
 *
 * The unique index `(rate_plan_id, room_category_id, rate_date)`
 * backs the upsert. If a row exists, it is updated; otherwise it
 * is inserted. The establishment_id is copied from the parent
 * plan to keep the RLS scoping consistent.
 */
final class SetDailyRateAction extends BaseAction
{
    public function execute(SetDailyRateInput $input): DailyRate
    {
        $plan = RatePlan::query()->find($input->rate_plan_id);
        if ($plan === null) {
            throw new RatePlanNotFoundException(sprintf(
                "Rate plan '%s' not found in this establishment.",
                $input->rate_plan_id
            ));
        }

        $categoryExists = RoomCategory::query()
            ->whereKey($input->room_category_id)
            ->exists();
        if (! $categoryExists) {
            throw new \DomainException(sprintf(
                "Room category '%s' not found in this establishment.",
                $input->room_category_id
            ));
        }

        return $this->transaction(function () use ($input, $plan): DailyRate {
            $dailyRate = DailyRate::updateOrCreate(
                [
                    'rate_plan_id' => $plan->id,
                    'room_category_id' => $input->room_category_id,
                    'rate_date' => $input->date->format('Y-m-d'),
                ],
                [
                    'establishment_id' => $plan->establishment_id,
                    'price' => $input->price,
                    'currency' => $input->currency,
                ]
            );

            $this->emit(new DailyRateSet(
                dailyRate: $dailyRate->fresh(),
                actorId: $input->actor_id,
                establishmentId: $plan->establishment_id,
            ));

            return $dailyRate->fresh();
        });
    }
}
