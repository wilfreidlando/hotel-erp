<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Seeders;

use App\Domain\Configuration\Models\CancellationPolicy;
use App\Domain\Configuration\Models\Currency;
use App\Domain\Configuration\Models\EarlyLatePolicy;
use App\Domain\Configuration\Models\NoShowPolicy;
use App\Domain\Configuration\Models\PaymentMethod;
use App\Domain\Configuration\Models\RatePeriod;
use App\Domain\Configuration\Models\SupportedLanguage;
use App\Domain\Configuration\Models\Tax;
use App\Domain\Establishment\Models\Establishment;

/**
 * HOTFIX-CHECKLIST Sprint HF1ter CONF-T11:
 *   Seeds a baseline configuration for every newly created establishment
 *   so the system is operational out of the box (DCD Module 1, l. 65:
 *   "Le système valide que les champs obligatoires (devise, taxes) sont
 *   renseignés avant d'autoriser l'activation").
 *
 * The seeder is idempotent: if a row with the same (establishment_id,
 * code) already exists it is left untouched. This means a follow-up
 * activation cannot wipe operator-tuned values.
 *
 * Baseline contents:
 *   - 2 currencies (EUR base, USD)
 *   - 2 taxes (VAT 20%, Tourist Tax Paris)
 *   - 1 cancellation policy (48h free, 50% after)
 *   - 1 no-show policy (2h qualification, first night penalty)
 *   - 1 early/late policy (3h grace early, 2h grace late)
 *   - 1 rate period (Haute saison — adjustment +20%)
 *   - 2 supported languages (fr default, en)
 *   - 2 payment methods (cash default, card)
 */
final class DefaultConfigurationSeeder
{
    public function seed(Establishment $establishment): void
    {
        $this->seedCurrencies($establishment);
        $this->seedTaxes($establishment);
        $this->seedPolicies($establishment);
        $this->seedRatePeriod($establishment);
        $this->seedLanguages($establishment);
        $this->seedPaymentMethods($establishment);
    }

    private function seedCurrencies(Establishment $establishment): void
    {
        $currencies = [
            ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'is_base' => true, 'exchange_rate_to_base' => '1.000000', 'base_currency' => 'EUR'],
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'is_base' => false, 'exchange_rate_to_base' => '1.085000', 'base_currency' => 'EUR'],
        ];

        foreach ($currencies as $data) {
            Currency::query()->updateOrCreate(
                [
                    'establishment_id' => $establishment->id,
                    'code' => $data['code'],
                ],
                array_merge([
                    'name' => $data['name'],
                    'symbol' => $data['symbol'],
                    'decimal_places' => 2,
                    'decimal_separator' => '.',
                    'thousands_separator' => ',',
                    'symbol_position' => Currency::POSITION_AFTER,
                    'is_base' => $data['is_base'],
                    'exchange_rate_to_base' => $data['exchange_rate_to_base'],
                    'base_currency' => $data['base_currency'],
                    'status' => Currency::STATUS_ACTIVE,
                ]),
            );
        }
    }

    private function seedTaxes(Establishment $establishment): void
    {
        $taxes = [
            [
                'code' => 'VAT20',
                'name' => 'TVA 20%',
                'type' => Tax::TYPE_VAT,
                'rate' => '0.2000',
                'applies_to' => 'total',
                'is_inclusive' => false,
            ],
            [
                'code' => 'TOURIST_TAX_PARIS',
                'name' => 'Taxe de séjour Paris',
                'type' => Tax::TYPE_TOURIST_TAX,
                'rate' => '0.0800',
                'applies_to' => 'room_rate',
                'is_inclusive' => true,
            ],
        ];

        foreach ($taxes as $data) {
            Tax::query()->updateOrCreate(
                [
                    'establishment_id' => $establishment->id,
                    'code' => $data['code'],
                ],
                array_merge([
                    'type' => $data['type'],
                    'rate' => $data['rate'],
                    'applies_to' => $data['applies_to'],
                    'is_inclusive' => $data['is_inclusive'],
                    'status' => Tax::STATUS_ACTIVE,
                ]),
            );
        }
    }

    private function seedPolicies(Establishment $establishment): void
    {
        CancellationPolicy::query()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => 'STD_48H_50',
            ],
            [
                'name' => 'Annulation standard 48h',
                'free_cancellation_hours' => 48,
                'penalty_type' => 'percent',
                'penalty_value' => '50.00',
                'is_refundable' => true,
                'status' => 'active',
            ],
        );

        NoShowPolicy::query()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => 'STD_NOSHOW_2H',
            ],
            [
                'name' => 'No-show après 2h',
                'qualification_delay_hours' => 2,
                'penalty_type' => 'first_night',
                'penalty_value' => '0.00',
                'release_room_for_resale' => true,
                'status' => 'active',
            ],
        );

        EarlyLatePolicy::query()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => 'STD_EARLY_LATE',
            ],
            [
                'name' => 'Politique standard early/late',
                'standard_checkin_time' => '15:00',
                'standard_checkout_time' => '11:00',
                'early_checkin_grace_hours' => 3,
                'early_checkin_fee' => '0.00',
                'late_checkout_grace_hours' => 2,
                'late_checkout_fee_per_hour' => '0.00',
                'late_checkout_fee_percent' => '0.00',
                'status' => 'active',
            ],
        );
    }

    private function seedRatePeriod(Establishment $establishment): void
    {
        RatePeriod::query()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => 'HIGH_SEASON_DEFAULT',
            ],
            [
                'name' => 'Haute saison',
                'season' => RatePeriod::SEASON_HIGH,
                'start_date' => '2026-07-01',
                'end_date' => '2026-08-31',
                'priority' => 50,
                'adjustment_percent' => '20.00',
                'is_override' => false,
                'status' => 'active',
            ],
        );
    }

    private function seedLanguages(Establishment $establishment): void
    {
        $languages = [
            ['code' => 'fr', 'name' => 'Français', 'is_default' => true, 'display_order' => 1],
            ['code' => 'en', 'name' => 'English', 'is_default' => false, 'display_order' => 2],
        ];

        foreach ($languages as $data) {
            SupportedLanguage::query()->updateOrCreate(
                [
                    'establishment_id' => $establishment->id,
                    'code' => $data['code'],
                ],
                [
                    'name' => $data['name'],
                    'is_default' => $data['is_default'],
                    'is_active' => true,
                    'display_order' => $data['display_order'],
                ],
            );
        }
    }

    private function seedPaymentMethods(Establishment $establishment): void
    {
        $methods = [
            ['code' => PaymentMethod::CODE_CASH, 'name' => 'Espèces', 'is_default' => true, 'display_order' => 1],
            ['code' => PaymentMethod::CODE_CARD, 'name' => 'Carte bancaire', 'is_default' => false, 'display_order' => 2],
        ];

        foreach ($methods as $data) {
            PaymentMethod::query()->updateOrCreate(
                [
                    'establishment_id' => $establishment->id,
                    'code' => $data['code'],
                ],
                [
                    'name' => $data['name'],
                    'is_active' => true,
                    'is_default' => $data['is_default'],
                    'display_order' => $data['display_order'],
                ],
            );
        }
    }
}
