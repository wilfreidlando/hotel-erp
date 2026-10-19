<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Rate\Models\FloorPrice;
use App\Domain\Rate\Models\PromoCode;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Rate\Models\RatePlanType;
use App\Domain\Rate\Models\YieldRule;
use App\Domain\RoomCategory\Models\RoomCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * D-102c — Seed catalogue M8 pour tous les établissements.
 *
 * D-097/D-098 ont identifié que `migrate:fresh --seed` laissait les
 * tables M8 critiques **vides** : aucun plancher, aucune promotion,
 * aucune règle de yield. Le moteur de calcul (M8-3 / M8-5 / M8-6)
 * savait exploiter ces éléments mais sans seed, l'exploitation
 * réelle n'avait aucun amortisseur (prix plancher jamais appliqué,
 * promotion jamais saisie, yield jamais déclenché). L'audit du 29
 * août a également noté que seul `DemoDataSeeder` créait un plan
 * tarifaire — et uniquement `BAR`, sans `PUBLIC`/`NEGOTIATED`/
 * `CORPORATE` — ce qui exposait 2 établissements `pending_validation`
 * et Golden Bay EUR sans aucun plan tarifaire.
 *
 * Idempotent : `updateOrCreate` sur des clés naturelles. Bypass RLS
 * identique à `ConfigurationSeeder` / `DefaultConfigurationSeeder`.
 *
 * Cohérent avec :
 *   - M8-5 (« un tarif ne peut jamais être inférieur au prix plancher »)
 *   - M8-11 (« les codes promo sont rattachés à un devis réel »)
 *   - M8-6 (« ajustements tarifaires selon occupation ou délai »)
 */
final class PricingSeeder extends Seeder
{
    public function run(): void
    {
        $bypassed = false;
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SET app.bypass_rls = 'true'");
            $bypassed = true;
        }

        try {
            $establishments = Establishment::withoutTenancy()
                ->orderBy('name')
                ->get();

            $this->command->info(sprintf(
                '[PricingSeeder] %d établissement(s) à traiter.',
                $establishments->count(),
            ));

            foreach ($establishments as $establishment) {
                $this->seedRatePlans($establishment);
                $this->seedFloorPrices($establishment);
                $this->seedPromoCodes($establishment);
                $this->seedYieldRules($establishment);
                $this->command->line('  ✓ '.$establishment->name);
            }

            $this->command->info('[PricingSeeder] Terminé.');
        } finally {
            if ($bypassed) {
                DB::statement('RESET app.bypass_rls');
            }
        }
    }

    /**
     * 4 plans tarifaires par établissement (BAR + PUBLIC + NEGOTIATED + CORPORATE).
     * Démo uniquement — l'opérateur ajuste les prix de base par catégorie
     * et publie ses plans via `PublishRatePlanAction` (ADR-0044).
     *
     * Codes stables pour idempotence :
     *   - `BAR`         : Best Available Rate — base publique
     *   - `PUBLIC`      : tarif web direct sans remise
     *   - `NEGOTIATED`  : tarif négocié (utilisé par `PartnerContract`)
     *   - `CORPORATE`   : tarif entreprise (agence, OPC)
     */
    private function seedRatePlans(Establishment $establishment): void
    {
        $currency = $establishment->currency ?: 'EUR';
        $baseRate = $currency === 'XAF' ? 65000.0 : 200.0;

        $plans = [
            [
                'code' => 'BAR',
                'name' => 'Best Available Rate',
                'type' => RatePlanType::BAR->value,
                'base_rate' => $baseRate,
            ],
            [
                'code' => 'PUBLIC',
                'name' => 'Tarif public',
                'type' => RatePlanType::PUBLIC->value,
                'base_rate' => $baseRate * 1.05,
            ],
            [
                'code' => 'NEGOTIATED',
                'name' => 'Tarif négocié',
                'type' => RatePlanType::NEGOTIATED->value,
                'base_rate' => $baseRate * 0.85,
            ],
            [
                'code' => 'CORPORATE',
                'name' => 'Tarif entreprise',
                'type' => RatePlanType::CORPORATE->value,
                'base_rate' => $baseRate * 0.90,
            ],
        ];

        foreach ($plans as $plan) {
            $rp = RatePlan::withoutTenancy()->updateOrCreate(
                [
                    'establishment_id' => $establishment->id,
                    'code' => $plan['code'],
                ],
                [
                    'name' => $plan['name'],
                    'type' => $plan['type'],
                    'base_rate' => $plan['base_rate'],
                    'currency' => $currency,
                    'valid_from' => '2026-01-01',
                    'valid_to' => null,
                    'min_stay' => 1,
                    'max_stay' => 30,
                    'min_advance_days' => 0,
                    'max_advance_days' => 365,
                    'restrictions' => '{}',
                    'is_active' => true,
                    'is_public' => $plan['type'] === RatePlanType::PUBLIC->value
                        || $plan['type'] === RatePlanType::BAR->value,
                    'status' => RatePlan::STATUS_DRAFT,
                    'cancellation_policy_id' => null,
                    'guarantee_policy_id' => null,
                ],
            );

            // Si la policy d'annulation par défaut existe, on la
            // rattache (sinon `PublishRatePlanAction` refusera).
            // La contrainte `cancellation_policy_id` est NOT NULL
            // depuis `2026_08_17_000005_add_policies_to_rate_plans.php`.
            $cancellation = DB::table('cancellation_policies')
                ->where('establishment_id', $establishment->id)
                ->where('code', 'STD_48H_50')
                ->value('id');
            $guarantee = DB::table('guarantee_policies')
                ->where('establishment_id', $establishment->id)
                ->where('code', 'STD_NO_GUARANTEE')
                ->value('id');

            if ($cancellation !== null && $rp->cancellation_policy_id === null) {
                DB::table('rate_plans')
                    ->where('id', $rp->id)
                    ->update(['cancellation_policy_id' => $cancellation]);
            }
            if ($guarantee !== null && $rp->guarantee_policy_id === null) {
                DB::table('rate_plans')
                    ->where('id', $rp->id)
                    ->update(['guarantee_policy_id' => $guarantee]);
            }
        }
    }

    /**
     * 1 prix plancher par catégorie de chambre par établissement.
     * Si `rate_period_id` est `null`, le plancher vaut pour toute l'année
     * (clé naturelle `(establishment_id, room_category_id, NULL)`).
     *
     * Montants indicatifs (XAF arrondi au multiple de 25, M6-8ter / D-032).
     */
    private function seedFloorPrices(Establishment $establishment): void
    {
        $currency = $establishment->currency ?: 'EUR';
        $categories = RoomCategory::withoutTenancy()
            ->where('establishment_id', $establishment->id)
            ->get();

        if ($categories->isEmpty()) {
            return;
        }

        foreach ($categories as $category) {
            // Plancher indicatif : 70% du base_rate de la catégorie,
            // arrondi au multiple de 25 si XAF (D-032).
            $rawFloor = (float) $category->base_rate * 0.7;
            if ($currency === 'XAF' || $currency === 'XOF') {
                $floor = (float) (intdiv((int) $rawFloor, 25) * 25);
            } else {
                $floor = round($rawFloor, 2);
            }

            FloorPrice::withoutTenancy()->updateOrCreate(
                [
                    'establishment_id' => $establishment->id,
                    'room_category_id' => $category->id,
                    'rate_period_id' => null,
                ],
                [
                    'floor_price' => $floor,
                    'currency' => $currency,
                ],
            );
        }
    }

    /**
     * 1 code promo d'exemple : `WELCOME10` (-10%, validité 6 mois,
     * quota 1000). Démo uniquement — l'opérateur crée ses propres
     * codes depuis l'écran Tarification.
     */
    private function seedPromoCodes(Establishment $establishment): void
    {
        $currency = $establishment->currency ?: 'EUR';

        PromoCode::withoutTenancy()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => 'WELCOME10',
            ],
            [
                'description' => 'Code de bienvenue : 10 % de remise sur le séjour.',
                'discount_kind' => 'PERCENT',
                'discount_value' => '10.00',
                'currency' => $currency,
                'min_nights' => 1,
                'min_total' => null,
                'valid_from' => now()->toDateString(),
                'valid_until' => now()->addMonths(6)->toDateString(),
                'max_uses_per_booking' => 1,
                'max_total_uses' => 1000,
                'current_uses' => 0,
                'room_category_ids' => null,
                'rate_plan_ids' => null,
                'is_active' => true,
            ],
        );
    }

    /**
     * 1 règle de yield d'exemple : `OCCUPANCY_ABOVE 80%` →
     * `PERCENT_INCREASE 15%`. Démo uniquement — l'opérateur crée ses
     * propres règles depuis l'écran Tarification.
     */
    private function seedYieldRules(Establishment $establishment): void
    {
        YieldRule::withoutTenancy()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'name' => 'Yield occupation haute',
            ],
            [
                'room_category_ids' => null,
                'condition_kind' => 'OCCUPANCY_ABOVE',
                'condition_threshold' => '80.00',
                'adjustment_kind' => 'PERCENT_INCREASE',
                'adjustment_value' => '15.00',
                'priority' => 50,
                'is_active' => true,
            ],
        );
    }
}