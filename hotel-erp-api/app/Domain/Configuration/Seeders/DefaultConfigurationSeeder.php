<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Seeders;

use App\Domain\Configuration\Models\CancellationPolicy;
use App\Domain\Configuration\Models\ChildrenPolicy;
use App\Domain\Configuration\Models\Currency;
use App\Domain\Configuration\Models\EarlyLatePolicy;
use App\Domain\Configuration\Models\GuaranteePolicy;
use App\Domain\Configuration\Models\ModificationPolicy;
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
 * `withoutTenancy()` (pas `::query()`) sur chaque `updateOrCreate` :
 * ce seeder tourne depuis un listener en file d'attente ou une
 * commande console, sans `TenancyContext` ambiant — sans ce
 * contournement, le scope tenant ne retrouve jamais la ligne
 * existante lors d'un réappel (même défaut que `DefaultWorkflowSeeder`,
 * Chantier 30, découvert le même jour en constatant qu'aucun des 6
 * établissements réels de la base de démonstration n'avait jamais
 * reçu cette configuration — le premier seeding réussissait par
 * accident, tout réappel/rattrapage échouait).
 *
 * Baseline contents (25 août 2026 — revu en audit, voir M06-configuration.md) :
 *   - 1 devise : celle déjà déclarée sur l'établissement
 *     (`establishment.currency`), jamais EUR/USD codés en dur —
 *     décimales et incrément d'arrondi dérivés via
 *     `Currency::resolveFor()` (D-027/D-032), jamais une constante
 *   - 2 taxes — TVA (19,25 %, taux camerounais en vigueur, connu et
 *     public — pas un taux inventé) et taxe de séjour (2 %, valeur de
 *     départ raisonnable, aucune source officielle unique par
 *     commune). Arbitrage du porteur produit (25 août 2026, revenant
 *     sur M6-8quater) : mieux vaut une valeur connue et modifiable
 *     par l'établissement qu'un onglet vide qui bloque la mise en
 *     route — la conformité fiscale exacte reste la responsabilité de
 *     l'établissement, jamais garantie par cette valeur de départ.
 *     La TVA n'est pas appliquée automatiquement partout : elle doit
 *     être rattachée à chaque article/service par l'opérateur
 *     (`PosItem`, `SpaService`, etc. — `TaxResolver::resolveFor()`
 *     est un pur FK, jamais une résolution par type). La taxe de
 *     séjour, elle, s'applique automatiquement à chaque nuitée dès
 *     qu'elle est active (`PostNightlyRoomChargeAction::
 *     resolveActiveTouristTax()`, résolution par type + statut)
 *   - 1 politique d'annulation (48h gratuit, 50 % après)
 *   - 1 politique de garantie — `TYPE_NONE`, permissive par défaut :
 *     satisfait la contrainte de publication d'un tarif (M6-4/ADR-0044)
 *     sans jamais exiger de garantie tant que l'opérateur n'en décide
 *     pas autrement
 *   - 1 politique de no-show (2h de délai, pénalité première nuit)
 *   - 1 politique de modification — permissive par défaut : aucun
 *     frais, aucun délai minimal, tout changement autorisé
 *   - 1 politique early/late (accueil 15h, départ 11h, sans frais)
 *   - 1 politique enfants — permissive par défaut : gratuit sous 5
 *     ans, tarif réduit jusqu'à 12 ans, lit d'appoint sans supplément
 *   - 1 plage tarifaire (Haute saison — ajustement +20 %)
 *   - 2 langues (fr par défaut, en)
 *   - 2 moyens de paiement (espèces par défaut, carte)
 *
 * Politiques encore hors périmètre de ce seeder (aucun consommateur
 * câblé à ce jour) : Animaux, Âge minimum, Caution et dommages,
 * Transfert/suspension, Overbooking, Groupe, Remboursement — voir
 * M6-É1.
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
        $resolved = Currency::resolveFor($establishment->id, $establishment->currency);

        Currency::withoutTenancy()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => $establishment->currency,
            ],
            [
                'name' => $establishment->currency,
                'symbol' => $resolved->symbol,
                'decimal_places' => $resolved->decimal_places,
                'rounding_increment' => $resolved->rounding_increment,
                'decimal_separator' => $resolved->decimal_separator,
                'thousands_separator' => $resolved->thousands_separator,
                'symbol_position' => $resolved->symbol_position,
                'is_base' => true,
                'exchange_rate_to_base' => '1.000000',
                'base_currency' => $establishment->currency,
                'status' => Currency::STATUS_ACTIVE,
            ],
        );
    }

    private function seedTaxes(Establishment $establishment): void
    {
        Tax::withoutTenancy()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => 'VAT_STD',
            ],
            [
                'name' => 'TVA',
                'type' => Tax::TYPE_VAT,
                'rate' => '0.1925',
                'applies_to' => 'total',
                'is_inclusive' => false,
                'status' => Tax::STATUS_ACTIVE,
            ],
        );

        Tax::withoutTenancy()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => 'TOURIST_TAX_STD',
            ],
            [
                'name' => 'Taxe de séjour',
                'type' => Tax::TYPE_TOURIST_TAX,
                'rate' => '0.0200',
                'applies_to' => 'room_rate',
                'is_inclusive' => false,
                'status' => Tax::STATUS_ACTIVE,
            ],
        );
    }

    private function seedPolicies(Establishment $establishment): void
    {
        CancellationPolicy::withoutTenancy()->updateOrCreate(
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
                'is_active' => true,
            ],
        );

        GuaranteePolicy::withoutTenancy()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => 'STD_NO_GUARANTEE',
            ],
            [
                'name' => 'Aucune garantie requise',
                'description' => 'Valeur de départ permissive — aucune garantie exigée à la réservation. Satisfait la règle de publication d\'un tarif (M6-4) sans imposer de contrainte tant que l\'établissement n\'en décide pas autrement.',
                'guarantee_type' => GuaranteePolicy::TYPE_NONE,
                'amount_value' => '0.00',
                'take_guarantee_after_hours' => 0,
                'is_active' => true,
            ],
        );

        NoShowPolicy::withoutTenancy()->updateOrCreate(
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
                'is_active' => true,
            ],
        );

        ModificationPolicy::withoutTenancy()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => 'STD_MODIFICATION_LIBRE',
            ],
            [
                'name' => 'Modification libre',
                'description' => 'Valeur de départ permissive — dates, chambre et catégorie modifiables sans frais ni délai minimal.',
                'allow_date_change' => true,
                'allow_room_change' => true,
                'allow_category_change' => true,
                'fee_on_modification' => false,
                'modification_fee' => '0.00',
                'min_hours_before_checkin' => 0,
                'is_active' => true,
            ],
        );

        EarlyLatePolicy::withoutTenancy()->updateOrCreate(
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
                'is_active' => true,
            ],
        );

        ChildrenPolicy::withoutTenancy()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => 'STD_ENFANTS',
            ],
            [
                'name' => 'Politique enfants standard',
                'description' => 'Valeur de départ permissive — gratuité sous 5 ans, tarif réduit jusqu\'à 12 ans, lit d\'appoint sans supplément.',
                'free_age_threshold' => 5,
                'child_age_max' => 12,
                'child_rate_percent' => '50.00',
                'max_extra_beds_per_room' => 1,
                'extra_bed_cost' => '0.00',
                'is_active' => true,
            ],
        );
    }

    private function seedRatePeriod(Establishment $establishment): void
    {
        RatePeriod::withoutTenancy()->updateOrCreate(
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
            SupportedLanguage::withoutTenancy()->updateOrCreate(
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
            PaymentMethod::withoutTenancy()->updateOrCreate(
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
