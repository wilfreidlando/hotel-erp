<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Establishment\Support\NightCalculator;
use App\Domain\Establishment\Support\NightHoursResolver;
use App\Domain\Rate\Actions\Inputs\CalculateRateInput;
use App\Domain\Rate\Exceptions\InvalidRatePeriodException;
use App\Domain\Rate\Exceptions\RatePlanNotFoundException;
use App\Domain\Rate\Models\DailyRate;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Support\BaseAction;

/**
 * Module 8 — Pricing engine.
 *
 * For a given (rate_plan, room_category, arrival, departure)
 * tuple, return the per-night price for every night of the stay.
 *
 * Algorithm:
 *   1. Load the rate plan (404 if missing).
 *   2. Validate that the room category is actually linked to the
 *      plan via the pivot.
 *   3. Validate that the stay falls inside the plan's validity
 *      window (valid_from..valid_to) and the length-of-stay
 *      restrictions (min_stay..max_stay).
 *   4. For each night (arrival, arrival+1, ..., departure-1):
 *      - if a `daily_rates` row exists for the
 *        (rate_plan, room_category, date) tuple, use its price.
 *      - otherwise, fall back to `rate_plans.base_rate`.
 *
 * The result is an array of `['date' => 'YYYY-MM-DD', 'price' => '...',
 * 'currency' => '...']` rows. The Action is read-only — no event
 * is emitted, no row is written.
 */
final class CalculateRateAction extends BaseAction
{
    public function __construct(
        private readonly NightHoursResolver $nightHours,
    ) {}

    /**
     * @return array<int,array{date:string,price:string,currency:string,source:string}>
     */
    public function execute(CalculateRateInput $input): array
    {
        $plan = RatePlan::query()->find($input->rate_plan_id);
        if ($plan === null) {
            throw new RatePlanNotFoundException(sprintf(
                "Rate plan '%s' not found in this establishment.",
                $input->rate_plan_id
            ));
        }

        // Verify the room category is linked to the plan.
        $linked = $plan->roomCategories()
            ->whereKey($input->room_category_id)
            ->exists();
        if (! $linked) {
            throw new \DomainException(sprintf(
                "Room category '%s' is not linked to rate plan '%s'.",
                $input->room_category_id,
                $plan->id
            ));
        }

        $arrival = $input->arrival_date;
        $departure = $input->departure_date;

        if ($departure <= $arrival) {
            throw new InvalidRatePeriodException(sprintf(
                "departure_date (%s) must be strictly after arrival_date (%s).",
                $departure->format('Y-m-d'),
                $arrival->format('Y-m-d')
            ));
        }

        // Length-of-stay restriction — la nuitée est comptée selon
        // les heures configurées de l'établissement du plan tarifaire
        // (NightCalculator), pas la seule différence de dates.
        $hours = $this->nightHours->resolve((string) $plan->establishment_id);
        $nights = NightCalculator::count(
            checkInDate: \Carbon\CarbonImmutable::parse($arrival->format('Y-m-d')),
            checkOutDate: \Carbon\CarbonImmutable::parse($departure->format('Y-m-d')),
            checkInTime: $hours['check_in_time'],
            checkOutTime: $hours['check_out_time'],
        );
        if (! $plan->acceptsLengthOfStay($nights)) {
            throw new InvalidRatePeriodException(sprintf(
                "Stay of %d night(s) is outside the plan's length-of-stay window [%d..%d].",
                $nights,
                $plan->min_stay,
                $plan->max_stay
            ));
        }

        // Validity window.
        if (! $plan->isValidOn($arrival)) {
            throw new InvalidRatePeriodException(sprintf(
                "Arrival date %s is outside the plan's validity window.",
                $arrival->format('Y-m-d')
            ));
        }

        // Bulk-load all overrides in one query for the nights in
        // [arrival, departure) keyed by date.
        $nights = [];
        $cursor = $arrival;
        while ($cursor < $departure) {
            $nights[] = $cursor->format('Y-m-d');
            $cursor = $cursor->modify('+1 day');
        }

        $overrides = DailyRate::query()
            ->where('rate_plan_id', $plan->id)
            ->where('room_category_id', $input->room_category_id)
            ->whereIn('rate_date', $nights)
            ->get()
            ->keyBy(fn (DailyRate $r) => $r->rate_date->format('Y-m-d'));

        $baseRate = (string) $plan->base_rate;
        $currency = $plan->currency;

        $rows = [];
        foreach ($nights as $date) {
            $override = $overrides->get($date);
            $rows[] = [
                'date' => $date,
                'price' => $override !== null ? (string) $override->price : $baseRate,
                'currency' => $override !== null ? $override->currency : $currency,
                'source' => $override !== null ? 'daily_rate' : 'base_rate',
            ];
        }

        return $rows;
    }
}
