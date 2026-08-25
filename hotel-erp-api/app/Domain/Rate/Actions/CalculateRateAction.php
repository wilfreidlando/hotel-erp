<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Configuration\Models\RatePeriod;
use App\Domain\Establishment\Support\NightCalculator;
use App\Domain\Establishment\Support\NightHoursResolver;
use App\Domain\Rate\Actions\Inputs\CalculateRateInput;
use App\Domain\Rate\Exceptions\InvalidRatePeriodException;
use App\Domain\Rate\Exceptions\RatePlanNotFoundException;
use App\Domain\Rate\Models\DailyRate;
use App\Domain\Rate\Models\FloorPrice;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Rate\Models\YieldRule;
use App\Domain\Rate\Support\EstablishmentOccupancyResolver;
use App\Domain\Support\BaseAction;
use Carbon\CarbonImmutable;

/**
 * Module 8 — Pricing engine.
 *
 * For a given (rate_plan, room_category, arrival, departure)
 * tuple, return the per-night price for every night of the stay.
 *
 * Algorithm (Chantier 28 — M8-1/M8-É14, M8-10/M8-É6, M8-5/M8-É3,
 * ADR-0060):
 *   1. Load the rate plan (404 if missing).
 *   2. Validate that the room category is actually linked to the
 *      plan via the pivot.
 *   3. Validate that the stay falls inside the plan's validity
 *      window (valid_from..valid_to) and the length-of-stay
 *      restrictions (min_stay..max_stay).
 *   4. For each night (arrival, arrival+1, ..., departure-1):
 *      a. if a `daily_rates` row exists for the
 *         (rate_plan, room_category, date) tuple, use its price as
 *         the night's base — it is already a concrete, final price
 *         for that day, so no rate-period multiplier applies to it.
 *      b. otherwise, start from `rate_plans.base_rate` and apply the
 *         active rate period's (M6 "plage tarifaire", M8-1)
 *         `adjustment_percent`, if one covers this night.
 *      c. apply every active yield rule (M8-10/M8-11) whose
 *         condition matches this night, in priority order.
 *      d. clamp the result to the resolved floor price (M8-5/M8-15) —
 *         the last step, never contoured by a's-c's combination.
 *
 * The result is an array of `['date' => 'YYYY-MM-DD', 'price' => '...',
 * 'currency' => '...', 'source' => ..., 'adjustments' => [...]]` rows.
 * The Action is read-only — no event is emitted, no row is written.
 */
final class CalculateRateAction extends BaseAction
{
    /**
     * Chantier 28 — M8-É7/M8-17 : voir la même note dans
     * QuoteReservationAction::CALC_SCALE.
     */
    private const CALC_SCALE = 4;

    public function __construct(
        private readonly NightHoursResolver $nightHours,
        private readonly EstablishmentOccupancyResolver $occupancy,
    ) {}

    /**
     * @return array<int,array{date:string,price:string,currency:string,source:string,floor_price:?string,adjustments:array<int,array<string,mixed>>}>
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
        $stayNights = NightCalculator::count(
            checkInDate: CarbonImmutable::parse($arrival->format('Y-m-d')),
            checkOutDate: CarbonImmutable::parse($departure->format('Y-m-d')),
            checkInTime: $hours['check_in_time'],
            checkOutTime: $hours['check_out_time'],
        );
        if (! $plan->acceptsLengthOfStay($stayNights)) {
            throw new InvalidRatePeriodException(sprintf(
                "Stay of %d night(s) is outside the plan's length-of-stay window [%d..%d].",
                $stayNights,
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
        //
        // Chantier 28 — les deux bornes sont normalisées à minuit
        // avant la boucle : `$arrival`/`$departure` peuvent porter une
        // heure (ex. deux appels `now()` distincts à quelques
        // microsecondes d'écart), et comparer des horodatages complets
        // avec `<` peut alors ajouter une nuit supplémentaire quand
        // `$departure` dépasse `$arrival + N jours` d'une fraction de
        // seconde — confirmé en tinker (2 nuits demandées, 3 générées).
        // La granularité métier ici est le jour, jamais l'heure.
        $arrivalDay = CarbonImmutable::parse($arrival->format('Y-m-d'));
        $departureDay = CarbonImmutable::parse($departure->format('Y-m-d'));
        $nights = [];
        $cursor = $arrivalDay;
        while ($cursor < $departureDay) {
            $nights[] = $cursor->format('Y-m-d');
            $cursor = $cursor->addDay();
        }

        $overrides = DailyRate::query()
            ->where('rate_plan_id', $plan->id)
            ->where('room_category_id', $input->room_category_id)
            ->whereIn('rate_date', $nights)
            ->get()
            ->keyBy(fn (DailyRate $r) => $r->rate_date->format('Y-m-d'));

        $establishmentId = (string) $plan->establishment_id;

        // Active rate periods covering this stay (M8-1/M8-É14) — bulk
        // loaded once, resolved per night below.
        $ratePeriods = RatePeriod::query()
            ->where('establishment_id', $establishmentId)
            ->where('status', RatePeriod::STATUS_ACTIVE)
            ->where('start_date', '<=', $departure->format('Y-m-d'))
            ->where('end_date', '>=', $arrival->format('Y-m-d'))
            ->orderBy('priority')
            ->get();

        // Active yield rules applicable to this category (M8-10/M8-É6,
        // ADR-0060 §3.1) — evaluated per night, lowest priority first.
        $yieldRules = YieldRule::query()
            ->where('establishment_id', $establishmentId)
            ->where('is_active', true)
            ->orderBy('priority')
            ->get()
            ->filter(fn (YieldRule $r) => $r->room_category_ids === null
                || $r->room_category_ids === []
                || in_array($input->room_category_id, $r->room_category_ids, true));

        // Floor prices for this category (M8-5/D-077) — the row with
        // `rate_period_id = null` is the "all year" fallback.
        $floorPrices = FloorPrice::query()
            ->where('establishment_id', $establishmentId)
            ->where('room_category_id', $input->room_category_id)
            ->get()
            ->keyBy(fn (FloorPrice $f) => $f->rate_period_id ?? 'ALL_YEAR');

        $baseRate = (string) $plan->base_rate;
        $currency = $plan->currency;

        $rows = [];
        foreach ($nights as $date) {
            $night = CarbonImmutable::parse($date);
            $override = $overrides->get($date);
            $adjustments = [];
            // Réinitialisé à chaque nuit — sinon une nuit avec override
            // hériterait par erreur de la plage active de la nuit
            // précédente (`$activePeriod` resterait celle du tour de
            // boucle passé, PHP ne réinitialise pas une variable de
            // boucle non réassignée).
            $activePeriod = null;

            if ($override !== null) {
                $price = (string) $override->price;
                $currencyForNight = $override->currency;
                $source = 'daily_rate';
            } else {
                $activePeriod = $ratePeriods->first(
                    fn (RatePeriod $p) => $p->isActiveOn($night) && $p->appliesToDayOfWeek($night->dayOfWeekIso),
                );
                $price = $baseRate;
                if ($activePeriod !== null && bccomp((string) $activePeriod->adjustment_percent, '0', 4) !== 0) {
                    $delta = bcmul($price, bcdiv((string) $activePeriod->adjustment_percent, '100', self::CALC_SCALE), self::CALC_SCALE);
                    $price = bcadd($price, $delta, self::CALC_SCALE);
                    $adjustments[] = [
                        'kind' => 'rate_period',
                        'id' => $activePeriod->id,
                        'name' => $activePeriod->name,
                        'adjustment_percent' => (string) $activePeriod->adjustment_percent,
                    ];
                }
                $currencyForNight = $currency;
                $source = 'base_rate';
            }

            [$price, $yieldApplied] = $this->applyYieldRules($price, $yieldRules, $establishmentId, $night, $stayNights);
            $adjustments = [...$adjustments, ...$yieldApplied];

            $floor = $floorPrices->get($activePeriod?->id) ?? $floorPrices->get('ALL_YEAR');
            if ($floor !== null) {
                $clamped = $floor->clamp($price);
                if (bccomp($clamped, $price, self::CALC_SCALE) !== 0) {
                    $adjustments[] = [
                        'kind' => 'floor_price',
                        'id' => $floor->id,
                        'floor_price' => (string) $floor->floor_price,
                    ];
                }
                $price = $clamped;
            }

            $rows[] = [
                'date' => $date,
                'price' => $price,
                'currency' => $currencyForNight,
                'source' => $source,
                // Chantier 28 — M8-15 : le plancher résolu pour cette
                // nuit, qu'il ait joué ou non — permet à l'appelant
                // (QuoteReservationAction) de vérifier qu'une promotion
                // ne fait pas descendre le total sous la somme des
                // planchers du séjour, même quand aucune nuit prise
                // individuellement n'a eu besoin d'être ramenée dessus.
                'floor_price' => $floor?->floor_price !== null ? (string) $floor->floor_price : null,
                'adjustments' => $adjustments,
            ];
        }

        return $rows;
    }

    /**
     * Apply every matching active yield rule to `$price`, in priority
     * order, and return the resulting price plus the list of
     * adjustments actually applied (empty if none matched).
     *
     * @param  \Illuminate\Support\Collection<int,YieldRule>  $rules
     * @return array{0:string,1:array<int,array<string,mixed>>}
     */
    private function applyYieldRules(
        string $price,
        \Illuminate\Support\Collection $rules,
        string $establishmentId,
        CarbonImmutable $night,
        int $stayNights,
    ): array {
        $applied = [];

        foreach ($rules as $rule) {
            if (! $this->yieldConditionMatches($rule, $establishmentId, $night, $stayNights)) {
                continue;
            }

            $delta = match ($rule->adjustment_kind) {
                YieldRule::ADJUSTMENT_PERCENT_INCREASE => bcmul($price, bcdiv((string) $rule->adjustment_value, '100', self::CALC_SCALE), self::CALC_SCALE),
                YieldRule::ADJUSTMENT_PERCENT_DECREASE => bcmul($price, bcdiv((string) $rule->adjustment_value, '100', self::CALC_SCALE), self::CALC_SCALE),
                YieldRule::ADJUSTMENT_AMOUNT_INCREASE, YieldRule::ADJUSTMENT_AMOUNT_DECREASE => (string) $rule->adjustment_value,
                default => '0',
            };

            $isDecrease = in_array($rule->adjustment_kind, [
                YieldRule::ADJUSTMENT_PERCENT_DECREASE,
                YieldRule::ADJUSTMENT_AMOUNT_DECREASE,
            ], true);

            $price = $isDecrease
                ? bcsub($price, $delta, self::CALC_SCALE)
                : bcadd($price, $delta, self::CALC_SCALE);

            // Un ajustement de rendement ne descend jamais sous zéro,
            // même avant l'application du plancher (garde minimale —
            // le plancher, s'il existe, prend ensuite le relais).
            if (bccomp($price, '0', self::CALC_SCALE) < 0) {
                $price = '0.0000';
            }

            $applied[] = [
                'kind' => 'yield_rule',
                'id' => $rule->id,
                'name' => $rule->name,
                'condition_kind' => $rule->condition_kind,
                'adjustment_kind' => $rule->adjustment_kind,
                'adjustment_value' => (string) $rule->adjustment_value,
            ];
        }

        return [$price, $applied];
    }

    private function yieldConditionMatches(
        YieldRule $rule,
        string $establishmentId,
        CarbonImmutable $night,
        int $stayNights,
    ): bool {
        return match ($rule->condition_kind) {
            YieldRule::CONDITION_OCCUPANCY_ABOVE => $this->occupancy->occupancyPercentFor($establishmentId, $night) > (float) $rule->condition_threshold,
            YieldRule::CONDITION_OCCUPANCY_BELOW => $this->occupancy->occupancyPercentFor($establishmentId, $night) < (float) $rule->condition_threshold,
            YieldRule::CONDITION_DAYS_BEFORE_ARRIVAL_BELOW => CarbonImmutable::now()->diffInDays($night, false) < (float) $rule->condition_threshold,
            YieldRule::CONDITION_DAYS_BEFORE_ARRIVAL_ABOVE => CarbonImmutable::now()->diffInDays($night, false) > (float) $rule->condition_threshold,
            YieldRule::CONDITION_LOS_ABOVE => $stayNights > (float) $rule->condition_threshold,
            default => false,
        };
    }
}
