<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Rate\Actions\Inputs\UpdateRatePlanInput;
use App\Domain\Rate\Events\RatePlanUpdated;
use App\Domain\Rate\Exceptions\InvalidRatePeriodException;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Support\BaseAction;

/**
 * Module 8 — Update an existing rate plan.
 *
 * Only the mutable fields of a rate plan can be updated:
 *   name, base_rate, valid_from, valid_to, min_stay, max_stay,
 *   closed_to_arrival, closed_to_departure, min_advance_days,
 *   max_advance_days, is_active.
 *
 * Immutable fields (intentional — they define the plan's
 * commercial identity and its tenant scope):
 *   code, type, establishment_id.
 */
final class UpdateRatePlanAction extends BaseAction
{
    public function execute(RatePlan $plan, UpdateRatePlanInput $input): RatePlan
    {
        $effectiveValidFrom = $input->valid_from ?? $plan->valid_from;
        $effectiveValidTo = $input->valid_to ?? $plan->valid_to;
        $effectiveMinStay = $input->min_stay ?? $plan->min_stay;
        $effectiveMaxStay = $input->max_stay ?? $plan->max_stay;
        $effectiveMinAdvance = $input->min_advance_days ?? $plan->min_advance_days;
        $effectiveMaxAdvance = $input->max_advance_days ?? $plan->max_advance_days;

        $this->validatePeriod(
            $effectiveValidFrom,
            $effectiveValidTo,
            $effectiveMinStay,
            $effectiveMaxStay,
            $effectiveMinAdvance,
            $effectiveMaxAdvance,
        );

        return $this->transaction(function () use ($plan, $input, $effectiveValidFrom, $effectiveValidTo): RatePlan {
            $data = array_filter([
                'name' => $input->name,
                'base_rate' => $input->base_rate,
                'valid_from' => $input->valid_from?->format('Y-m-d'),
                'valid_to' => $input->valid_to?->format('Y-m-d'),
                'min_stay' => $input->min_stay,
                'max_stay' => $input->max_stay,
                'closed_to_arrival' => $input->closed_to_arrival,
                'closed_to_departure' => $input->closed_to_departure,
                'min_advance_days' => $input->min_advance_days,
                'max_advance_days' => $input->max_advance_days,
                'is_active' => $input->is_active,
                'description' => $input->description,
                'is_public' => $input->is_public,
                'is_sellable_on_ota' => $input->is_sellable_on_ota,
                'includes_breakfast' => $input->includes_breakfast,
                'cancellation_policy_id' => $input->cancellation_policy_id,
                'guarantee_policy_id' => $input->guarantee_policy_id,
            ], static fn ($v) => $v !== null);

            // `array_filter` keeps keys with literal null values; we
            // already short-circuited them, but be defensive: the
            // valid_from/valid_to casts are derived from
            // DateTimeInterface, so this only runs when the caller
            // actually sent the field.
            if (array_key_exists('valid_from', $data) && $data['valid_from'] === null) {
                unset($data['valid_from']);
            }
            if (array_key_exists('valid_to', $data) && $data['valid_to'] === null) {
                unset($data['valid_to']);
            }

            $plan->fill($data);
            $plan->save();

            $this->emit(new RatePlanUpdated(
                ratePlan: $plan->fresh(),
                actorId: $input->actor_id,
                establishmentId: $plan->establishment_id,
            ));

            return $plan->fresh();
        });
    }

    private function validatePeriod(
        \DateTimeInterface $validFrom,
        ?\DateTimeInterface $validTo,
        int $minStay,
        int $maxStay,
        int $minAdvanceDays,
        int $maxAdvanceDays,
    ): void {
        if ($validTo !== null && $validTo < $validFrom) {
            throw new InvalidRatePeriodException(sprintf(
                "valid_to (%s) must be on or after valid_from (%s).",
                $validTo->format('Y-m-d'),
                $validFrom->format('Y-m-d')
            ));
        }
        if ($minStay > $maxStay) {
            throw new InvalidRatePeriodException(sprintf(
                "min_stay (%d) must be <= max_stay (%d).",
                $minStay,
                $maxStay
            ));
        }
        if ($minAdvanceDays > $maxAdvanceDays) {
            throw new InvalidRatePeriodException(sprintf(
                "min_advance_days (%d) must be <= max_advance_days (%d).",
                $minAdvanceDays,
                $maxAdvanceDays
            ));
        }
    }
}
