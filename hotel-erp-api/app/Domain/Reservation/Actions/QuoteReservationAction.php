<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Configuration\Models\Tax;
use App\Domain\Establishment\Support\NightCalculator;
use App\Domain\Establishment\Support\NightHoursResolver;
use App\Domain\Rate\Actions\CalculateRateAction;
use App\Domain\Rate\Actions\Inputs\CalculateRateInput;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Rate\Models\RatePlanType;
use App\Domain\Reservation\Actions\Inputs\QuoteRequestInput;
use App\Domain\Support\BaseAction;
use Carbon\CarbonImmutable;

/**
 * Module 9 — Pricing engine quote.
 *
 * Combines the per-night rate (via {@see CalculateRateAction}) with
 * the establishment's active taxes. Output:
 *
 *   - per-night breakdown  (date, base price, source override?)
 *   - subtotal             (sum of nightly rates)
 *   - tax lines            (one row per active tax, per-night spread)
 *   - grand total          (subtotal + tax totals)
 *
 * This action is read-only — it never writes. It is invoked by the
 * public quote endpoint AND by {@see CreateReservationAction} to
 * price the stay at booking time.
 *
 * HOTFIX-CHECKLIST Sprint HF1ter CONF-T6:
 *   Tax application is now filtered by `applies_to`. Previously every
 *   active tax was applied to the full subtotal, double-counting
 *   `tourist_tax` (which only applies to `room_rate`). The action now
 *   groups taxes by scope and applies each to its proper base:
 *     - `room_rate`   → nights subtotal
 *     - `food`        → food extras subtotal (0 for room-only quote)
 *     - `beverage`    → beverage extras subtotal
 *     - `extra`       → extras subtotal
 *     - `total` (default) → full subtotal
 */
final class QuoteReservationAction extends BaseAction
{
    public const APPLIES_TO_ROOM_RATE = 'room_rate';
    public const APPLIES_TO_FOOD = 'food';
    public const APPLIES_TO_BEVERAGE = 'beverage';
    public const APPLIES_TO_EXTRA = 'extra';
    public const APPLIES_TO_TOTAL = 'total';

    /**
     * Chantier 28 — M8-É7/M8-17 : l'échelle intermédiaire était figée à 2
     * décimales, quelle que soit la devise de l'établissement — un
     * arrondi intermédiaire interdit par M8-17 pour toute devise dont le
     * nombre de décimales diffère de 2. 4 décimales couvrent toute
     * devise réaliste (aucune n'en porte plus de 3) sans jamais perdre
     * de précision avant le dernier arrondi, qui reste hors de cette
     * action — M8-19 le réserve au total à payer (M30).
     */
    private const CALC_SCALE = 4;

    public function __construct(
        private readonly CalculateRateAction $calculateRate,
        private readonly NightHoursResolver $nightHours,
    ) {}

    /**
     * @return array{
     *     nights: int,
     *     currency: string,
     *     rate_plan: array{id:string,code:string,name:string,type:string},
     *     nights_breakdown: array<int, array<string,mixed>>,
     *     subtotal: string,
     *     taxes: array<int, array<string,mixed>>,
     *     tax_total: string,
     *     grand_total: string
     * }
     */
    public function execute(QuoteRequestInput $input): array
    {
        /** @var RatePlan|null $plan */
        $plan = RatePlan::query()->find($input->rate_plan_id);
        if ($plan === null) {
            throw new \App\Domain\Rate\Exceptions\RatePlanNotFoundException(
                "Rate plan '{$input->rate_plan_id}' not found."
            );
        }

        $rateRows = $this->calculateRate->execute(new CalculateRateInput(
            rate_plan_id: $input->rate_plan_id,
            room_category_id: $input->room_category_id,
            arrival_date: $input->check_in_date,
            departure_date: $input->check_out_date,
        ));

        $currency = $rateRows[0]['currency'] ?? $plan->currency;

        $nightsSubtotal = '0.0000';
        foreach ($rateRows as $row) {
            $nightsSubtotal = bcadd($nightsSubtotal, (string) $row['price'], self::CALC_SCALE);
        }

        // Extras breakdown (food / beverage / other) — future use, V1
        // returns 0 since the quote endpoint doesn't carry extras.
        $foodSubtotal = '0.0000';
        $beverageSubtotal = '0.0000';
        $extrasSubtotal = '0.0000';

        $subtotal = bcadd(
            bcadd(bcadd($nightsSubtotal, $foodSubtotal, self::CALC_SCALE), $beverageSubtotal, self::CALC_SCALE),
            $extrasSubtotal,
            self::CALC_SCALE,
        );

        // Active taxes for the establishment, filtered by effective date.
        $taxes = Tax::query()
            ->where('status', Tax::STATUS_ACTIVE)
            ->get()
            ->filter(fn (Tax $t) => $t->isEffectiveOn($input->check_in_date));

        $taxLines = [];
        $taxTotal = '0.0000';

        foreach ($taxes as $tax) {
            $base = $this->resolveBaseForTax(
                $tax->applies_to,
                $nightsSubtotal,
                $foodSubtotal,
                $beverageSubtotal,
                $extrasSubtotal,
                $subtotal,
            );

            $amount = bcmul($base, (string) $tax->rate, self::CALC_SCALE);
            $taxTotal = bcadd($taxTotal, $amount, self::CALC_SCALE);
            $taxLines[] = [
                'id' => $tax->id,
                'code' => $tax->code,
                'name' => $tax->name,
                'type' => $tax->type,
                'rate' => (string) $tax->rate,
                'amount' => $amount,
                'base' => $base,
                'is_inclusive' => $tax->is_inclusive,
                'applies_to' => $tax->applies_to ?? self::APPLIES_TO_TOTAL,
            ];
        }

        $grand = bcadd($subtotal, $taxTotal, self::CALC_SCALE);

        // M9 — la nuitée affichée suit la règle métier (heures
        // configurées de l'établissement), pas le nombre de lignes du
        // breakdown (qui reste la granularité tarifaire par date).
        $hours = $this->nightHours->resolve((string) $plan->establishment_id);
        $nights = NightCalculator::count(
            checkInDate: $input->check_in_date,
            checkOutDate: $input->check_out_date,
            checkInTime: $hours['check_in_time'],
            checkOutTime: $hours['check_out_time'],
        );

        return [
            'nights' => $nights,
            'currency' => $currency,
            'rate_plan' => [
                'id' => $plan->id,
                'code' => $plan->code,
                'name' => $plan->name,
                'type' => $plan->type,
                'type_label' => RatePlanType::tryFrom($plan->type)?->label() ?? $plan->type,
            ],
            'nights_breakdown' => $rateRows,
            'subtotal' => $subtotal,
            'taxes' => $taxLines,
            'tax_total' => $taxTotal,
            'grand_total' => $grand,
        ];
    }

    /**
     * Resolve the tax base string by `applies_to` scope.
     */
    private function resolveBaseForTax(
        ?string $appliesTo,
        string $nightsSubtotal,
        string $foodSubtotal,
        string $beverageSubtotal,
        string $extrasSubtotal,
        string $totalSubtotal,
    ): string {
        return match ($appliesTo) {
            self::APPLIES_TO_ROOM_RATE => $nightsSubtotal,
            self::APPLIES_TO_FOOD => $foodSubtotal,
            self::APPLIES_TO_BEVERAGE => $beverageSubtotal,
            self::APPLIES_TO_EXTRA => $extrasSubtotal,
            default => $totalSubtotal,
        };
    }

    /**
     * Get the date list for a stay window.
     *
     * @return array<int,string>
     */
    private function dateRange(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $dates = [];
        $cursor = $start;
        while ($cursor < $end) {
            $dates[] = $cursor->toDateString();
            $cursor = $cursor->addDay();
        }
        return $dates;
    }
}
