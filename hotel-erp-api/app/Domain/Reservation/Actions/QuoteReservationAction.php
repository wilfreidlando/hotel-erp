<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Configuration\Models\ChildrenPolicy;
use App\Domain\Configuration\Models\Tax;
use App\Domain\Establishment\Support\NightCalculator;
use App\Domain\Establishment\Support\NightHoursResolver;
use App\Domain\Rate\Actions\ApplyPromoCodeAction;
use App\Domain\Rate\Actions\CalculateRateAction;
use App\Domain\Rate\Actions\Inputs\CalculateRateInput;
use App\Domain\Rate\Models\PromoCode;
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
        private readonly ApplyPromoCodeAction $applyPromoCode,
    ) {}

    /**
     * @return array{
     *     nights: int,
     *     currency: string,
     *     rate_plan: array{id:string,code:string,name:string,type:string},
     *     nights_breakdown: array<int, array<string,mixed>>,
     *     subtotal: string,
     *     group_discount_total: string,
     *     promo_code: ?array{id:string,code:string},
     *     discount_total: string,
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
        $floorSum = '0.0000';
        foreach ($rateRows as $row) {
            $nightsSubtotal = bcadd($nightsSubtotal, (string) $row['price'], self::CALC_SCALE);
            if ($row['floor_price'] !== null) {
                $floorSum = bcadd($floorSum, (string) $row['floor_price'], self::CALC_SCALE);
            }
        }

        // Chantier 30 — M9/M8, ChildrenPolicy jusqu'ici jamais
        // consultée : les enfants comptés (`children`) n'influençaient
        // jamais le prix. Un enfant sous `free_age_threshold` reste
        // gratuit ; entre le seuil et `child_age_max`, un supplément
        // de `child_rate_percent` % du tarif adulte de CHAQUE nuit
        // s'ajoute au sous-total, avant remise promo et taxes (même
        // base que le tarif adulte qu'il complète). Sans âges fournis
        // (`child_ages` absent — cas d'un appelant antérieur à ce
        // champ), aucun supplément n'est calculé : silencieux plutôt
        // que de deviner un âge. Le lit d'appoint (`extra_bed_cost`,
        // `max_extra_beds_per_room`) n'est volontairement pas câblé
        // ici — la règle de calcul du nombre de lits nécessaires
        // (occupation totale vs capacité de base de la catégorie)
        // n'est pas tranchée, signalé au porteur produit plutôt que
        // décidé seul.
        if ($input->child_ages !== null && $input->child_ages !== []) {
            $policy = ChildrenPolicy::query()
                ->where('establishment_id', $plan->establishment_id)
                ->where('is_active', true)
                ->first();

            if ($policy !== null) {
                foreach ($rateRows as $row) {
                    foreach ($input->child_ages as $age) {
                        $nightsSubtotal = bcadd(
                            $nightsSubtotal,
                            $policy->childSurchargeForNight((int) $age, (string) $row['price']),
                            self::CALC_SCALE,
                        );
                    }
                }
            }
        }

        // ADR-0063 — remise de tarif de groupe : un pourcentage simple
        // sur le sous-total des nuitées, jamais sous le plancher de
        // la période (même garde-fou que le code promo, sans passer
        // par `ApplyPromoCodeAction` — ni quota ni code à consommer,
        // c'est un avantage automatique de politique, pas un code
        // saisi par le client). Appliquée avant le code promo pour
        // que les deux, si un jour cumulés, restent additifs plutôt
        // que composés.
        $groupDiscountTotal = '0.0000';
        if ($input->group_discount_percent !== null) {
            $groupDiscountTotal = bcdiv(
                bcmul($nightsSubtotal, $input->group_discount_percent, self::CALC_SCALE),
                '100',
                self::CALC_SCALE,
            );
            $afterGroupDiscount = bcsub($nightsSubtotal, $groupDiscountTotal, self::CALC_SCALE);
            if (bccomp($afterGroupDiscount, $floorSum, self::CALC_SCALE) < 0) {
                $groupDiscountTotal = bcsub($nightsSubtotal, $floorSum, self::CALC_SCALE);
                $afterGroupDiscount = $floorSum;
            }
            $nightsSubtotal = $afterGroupDiscount;
        }

        // Chantier 28 — M8-14/15 : un code promo réduit le sous-total
        // des nuitées (le "sous-total éligible" du modèle PromoCode),
        // avant que les taxes ne soient calculées — la taxe de séjour
        // porte sur ce qui est effectivement facturé, pas sur un prix
        // catalogue jamais demandé au client. ApplyPromoCodeAction
        // refuse elle-même (PromoCodeFloorViolationException) si le
        // résultat descend sous la somme des planchers du séjour.
        $promoCodeInfo = null;
        $discountTotal = '0.0000';
        if ($input->promo_code !== null) {
            /** @var PromoCode $resolvedPromo */
            ['promo_code' => $resolvedPromo, 'discount' => $discountTotal] = $this->applyPromoCode->execute(
                establishmentId: (string) $plan->establishment_id,
                code: $input->promo_code,
                nights: count($rateRows),
                eligibleSubtotal: $nightsSubtotal,
                ratePlanId: $input->rate_plan_id,
                roomCategoryId: $input->room_category_id,
                floorSum: $floorSum,
            );
            $nightsSubtotal = bcsub($nightsSubtotal, $discountTotal, self::CALC_SCALE);
            $promoCodeInfo = ['id' => $resolvedPromo->id, 'code' => $resolvedPromo->code];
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
            'group_discount_total' => $groupDiscountTotal,
            'promo_code' => $promoCodeInfo,
            'discount_total' => $discountTotal,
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
