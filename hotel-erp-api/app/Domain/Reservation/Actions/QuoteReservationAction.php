<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Configuration\Models\Tax;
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
 */
final class QuoteReservationAction extends BaseAction
{
    public function __construct(
        private readonly CalculateRateAction $calculateRate,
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

        $nights = $this->calculateRate->execute(new CalculateRateInput(
            rate_plan_id: $input->rate_plan_id,
            room_category_id: $input->room_category_id,
            arrival_date: $input->check_in_date,
            departure_date: $input->check_out_date,
        ));

        $currency = $nights[0]['currency'] ?? $plan->currency;

        $subtotal = '0.00';
        foreach ($nights as $row) {
            $subtotal = bcadd($subtotal, (string) $row['price'], 2);
        }

        // Active taxes for the establishment. Inclusive vs exclusive
        // is honoured at the response level (display) — both add up
        // to the grand total so the booking engine can render the
        // same envelope for both kinds.
        $taxes = Tax::query()
            ->where('status', Tax::STATUS_ACTIVE)
            ->get()
            ->filter(fn (Tax $t) => $t->isEffectiveOn($input->check_in_date));

        $taxLines = [];
        $taxTotal = '0.00';
        foreach ($taxes as $tax) {
            $amount = bcmul($subtotal, (string) $tax->rate, 2);
            $taxTotal = bcadd($taxTotal, $amount, 2);
            $taxLines[] = [
                'id' => $tax->id,
                'code' => $tax->code,
                'name' => $tax->name,
                'type' => $tax->type,
                'rate' => (string) $tax->rate,
                'amount' => $amount,
                'is_inclusive' => $tax->is_inclusive,
                'applies_to' => $tax->applies_to,
            ];
        }

        $grand = bcadd($subtotal, $taxTotal, 2);

        return [
            'nights' => count($nights),
            'currency' => $currency,
            'rate_plan' => [
                'id' => $plan->id,
                'code' => $plan->code,
                'name' => $plan->name,
                'type' => $plan->type,
                'type_label' => RatePlanType::tryFrom($plan->type)?->label() ?? $plan->type,
            ],
            'nights_breakdown' => $nights,
            'subtotal' => $subtotal,
            'taxes' => $taxLines,
            'tax_total' => $taxTotal,
            'grand_total' => $grand,
        ];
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
