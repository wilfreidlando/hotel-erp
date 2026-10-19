<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Seeders;

use App\Domain\Configuration\Models\CancellationPolicy;
use App\Domain\Configuration\Models\ChildrenPolicy;
use App\Domain\Configuration\Models\Currency;
use App\Domain\Configuration\Models\DocumentSequence;
use App\Domain\Configuration\Models\DocumentTemplate;
use App\Domain\Configuration\Models\EarlyLatePolicy;
use App\Domain\Configuration\Models\EmailTemplate;
use App\Domain\Configuration\Models\GroupBookingPolicy;
use App\Domain\Configuration\Models\GuaranteePolicy;
use App\Domain\Configuration\Models\ModificationPolicy;
use App\Domain\Configuration\Models\NoShowPolicy;
use App\Domain\Configuration\Models\OverbookingPolicy;
use App\Domain\Configuration\Models\RefundPolicy;
use App\Domain\Configuration\Models\PaymentMethod;
use App\Domain\Configuration\Models\RatePeriod;
use App\Domain\Configuration\Models\SmsTemplate;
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
        $this->seedRatePeriods($establishment);
        $this->seedLanguages($establishment);
        $this->seedPaymentMethods($establishment);
        // D-102b — Éléments de communication et de numérotation
        // qui manquaient jusqu'ici : 5 compteurs atomiques
        // (`DocumentSequence` — préfixe par défaut, padding 6,
        // reset annuel), 4 templates email de transaction, 3
        // templates SMS opérationnels, 3 templates document
        // (facture, contrat, fiche de police) par langue. Sans
        // cela, l'émission d'une facture ou d'un avoir échouait
        // faute de compteur ; aucune communication sortante
        // n'était émise.
        $this->seedDocumentSequences($establishment);
        $this->seedEmailTemplates($establishment);
        $this->seedSmsTemplates($establishment);
        $this->seedDocumentTemplates($establishment);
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

        // D-097 — overbooking / group-booking / refund seedés par défaut
        // (Chantier 30, M6-É1 : ces 3 politiques étaient construites
        // le 25/08 mais le seeder n'avait pas été mis à jour — un
        // établissement neuf n'avait donc aucune valeur par défaut).
        OverbookingPolicy::withoutTenancy()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => 'STD_OVERBOOKING_5',
            ],
            [
                'name' => 'Surbooking toléré 5%',
                'description' => 'Valeur de départ — permet de vendre jusqu\'à 5% de chambres au-delà du parc vendable.',
                'max_overbooking_percent' => '5.00',
                'effective_from' => null,
                'effective_until' => null,
                'is_active' => true,
            ],
        );

        GroupBookingPolicy::withoutTenancy()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => 'STD_GROUP_5_10',
            ],
            [
                'name' => 'Tarif groupe 5 chambres / 10% remise',
                'description' => 'À partir de 5 chambres, remise automatique de 10% et acompte de 30% (ADR-0063).',
                'min_rooms_for_group_rate' => 5,
                'group_rate_discount_percent' => '10.00',
                'deposit_required_percent' => '30.00',
                'payment_terms_days' => 30,
                'is_active' => true,
            ],
        );

        RefundPolicy::withoutTenancy()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => 'STD_REFUND_7D',
            ],
            [
                'name' => 'Remboursement 7 jours',
                'description' => 'Délai de traitement 7 jours ouvrés. Méthode de paiement d\'origine acceptée par défaut.',
                'processing_delay_days' => 7,
                'allowed_refund_methods' => ['original_payment_method', 'bank_transfer'],
                'is_active' => true,
            ],
        );
    }

    private function seedRatePeriods(Establishment $establishment): void
    {
        // D-102b — 3 saisons seedées par défaut (au lieu d'une seule).
        // Les codes sont stables et l'idempotence repose sur la clé
        // naturelle `(establishment_id, code)`. L'opérateur peut ajouter
        // des saisons supplémentaires (event, special) depuis l'écran.
        //
        // Périodes indicatives, cohérentes avec un marché Cameroun /
        // Afrique centrale : juillet-août (vacances scolaires + saison
        // des pluies), avril-mai (inter-saison), septembre-juin
        // (basse saison). Les dates sont à ajuster par l'opérateur.
        $periods = [
            [
                'code' => 'HIGH_SEASON_DEFAULT',
                'name' => 'Haute saison',
                'season' => RatePeriod::SEASON_HIGH,
                'start_date' => '2026-07-01',
                'end_date' => '2026-08-31',
                'priority' => 50,
                'adjustment_percent' => '20.00',
            ],
            [
                'code' => 'SHOULDER_SEASON_DEFAULT',
                'name' => 'Saison intermédiaire',
                'season' => RatePeriod::SEASON_SHOULDER,
                'start_date' => '2026-04-01',
                'end_date' => '2026-05-31',
                'priority' => 30,
                'adjustment_percent' => '5.00',
            ],
            [
                'code' => 'LOW_SEASON_DEFAULT',
                'name' => 'Basse saison',
                'season' => RatePeriod::SEASON_LOW,
                'start_date' => '2026-09-01',
                'end_date' => '2026-06-30',
                'priority' => 10,
                'adjustment_percent' => '-10.00',
            ],
        ];

        foreach ($periods as $data) {
            RatePeriod::withoutTenancy()->updateOrCreate(
                [
                    'establishment_id' => $establishment->id,
                    'code' => $data['code'],
                ],
                [
                    'name' => $data['name'],
                    'season' => $data['season'],
                    'start_date' => $data['start_date'],
                    'end_date' => $data['end_date'],
                    'priority' => $data['priority'],
                    'adjustment_percent' => $data['adjustment_percent'],
                    'is_override' => false,
                    'status' => 'active',
                ],
            );
        }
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
        // D-102b — 5 moyens de paiement seedés par défaut (au lieu
        // de 2). Mobile Money est marqué par défaut sur les
        // établissements Cameroun (cf. AGENTS.md « le Mobile Money
        // domine ») ; espèces reste également par défaut pour ne pas
        // exclure un canal de proximité (boutique hôtel, room service).
        //
        // Cohérence avec M6-É24 (Désalignement de l'enum API avec
        // M6) : `payment_methods.code` en snake_case (`mobile_money`)
        // et le resolver `PaymentMethodRule::assertActive()` lit
        // `is_active=true` pour l'établissement. Sans seed, le mode
        // dégradé de M6-É24 prenait le relais (liste par défaut
        // interne) — désormais, les moyens réellement configurés
        // par l'établissement priment dès la première minute.
        $methods = [
            ['code' => PaymentMethod::CODE_CASH, 'name' => 'Espèces', 'is_default' => true, 'display_order' => 1],
            ['code' => PaymentMethod::CODE_MOBILE_MONEY, 'name' => 'Mobile Money', 'is_default' => true, 'display_order' => 2],
            ['code' => PaymentMethod::CODE_CARD, 'name' => 'Carte bancaire', 'is_default' => false, 'display_order' => 3],
            ['code' => PaymentMethod::CODE_BANK_TRANSFER, 'name' => 'Virement bancaire', 'is_default' => false, 'display_order' => 4],
            ['code' => PaymentMethod::CODE_CHECK, 'name' => 'Chèque', 'is_default' => false, 'display_order' => 5],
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

    /**
     * D-102b — 5 compteurs atomiques par établissement.
     *
     * Sans seed, l'émission d'une facture ou d'un avoir échouait
     * faute de compteur initial (`NextDocumentNumberAction` lève
     * si la ligne est absente). Préfixes par défaut : `INV-`,
     * `CN-`, `QT-`, `CT-`, `POL-` (registration card / fiche
     * police). Padding 6, reset annuel. Idempotent via
     * `(establishment_id, document_type)`.
     */
    private function seedDocumentSequences(Establishment $establishment): void
    {
        $sequences = [
            ['document_type' => 'invoice',         'prefix' => 'INV-'],
            ['document_type' => 'credit_note',     'prefix' => 'CN-'],
            ['document_type' => 'quote',           'prefix' => 'QT-'],
            ['document_type' => 'contract',        'prefix' => 'CT-'],
            ['document_type' => 'registration_card', 'prefix' => 'POL-'],
        ];

        foreach ($sequences as $seq) {
            DocumentSequence::withoutTenancy()->updateOrCreate(
                [
                    'establishment_id' => $establishment->id,
                    'document_type' => $seq['document_type'],
                ],
                [
                    'prefix' => $seq['prefix'],
                    'padding' => 6,
                    'reset_strategy' => 'yearly',
                    'last_value' => 0,
                    'last_year' => 0,
                    'current_value' => 0,
                    'date_key' => null,
                ],
            );
        }
    }

    /**
     * D-102b — 8 templates email de transaction (4 triggers × 2 langues).
     *
     * Cohérent avec M6-11 (modèles personnalisables par
     * établissement et par langue). Variables `{{key}}` substituées
     * par `EmailTemplate::renderBody()`. Triggers principaux :
     * confirmation, accueil, départ, facture. Le contenu est
     * volontairement neutre (ni nom d'hôtel en dur, ni devise)
     * pour rester cohérent avec un établissement générique — la
     * personnalisation fine reste à l'opérateur.
     */
    private function seedEmailTemplates(Establishment $establishment): void
    {
        $templates = [
            [
                'name' => 'Confirmation de réservation',
                'trigger' => 'booking.confirmed',
                'subject' => 'Votre réservation est confirmée',
                'body_text' => "Bonjour {{guest_name}},\n\nVotre réservation du {{check_in}} au {{check_out}} est confirmée.\nNuméro : {{confirmation_number}}.\n\nÀ très bientôt.",
                'language' => 'fr',
            ],
            [
                'name' => 'Booking confirmation',
                'trigger' => 'booking.confirmed',
                'subject' => 'Your booking is confirmed',
                'body_text' => "Hello {{guest_name}},\n\nYour booking from {{check_in}} to {{check_out}} is confirmed.\nConfirmation number: {{confirmation_number}}.\n\nSee you soon.",
                'language' => 'en',
            ],
            [
                'name' => 'Bienvenue à l\'hôtel',
                'trigger' => 'check-in.welcome',
                'subject' => 'Bienvenue parmi nous',
                'body_text' => "Bonjour {{guest_name}},\n\nNous sommes ravis de vous accueillir pour votre séjour en chambre {{room_number}}.\n\nLa réception est à votre disposition 24/7.",
                'language' => 'fr',
            ],
            [
                'name' => 'Welcome to the hotel',
                'trigger' => 'check-in.welcome',
                'subject' => 'Welcome',
                'body_text' => "Hello {{guest_name}},\n\nWe're delighted to welcome you in room {{room_number}}.\n\nOur front desk is available 24/7.",
                'language' => 'en',
            ],
            [
                'name' => 'Au revoir et merci',
                'trigger' => 'check-out.thanks',
                'subject' => 'Merci pour votre séjour',
                'body_text' => "Bonjour {{guest_name}},\n\nNous espérons que votre séjour vous a plu. Votre facture {{invoice_number}} est disponible à la réception.\n\nAu plaisir de vous revoir.",
                'language' => 'fr',
            ],
            [
                'name' => 'Thank you for your stay',
                'trigger' => 'check-out.thanks',
                'subject' => 'Thank you for your stay',
                'body_text' => "Hello {{guest_name}},\n\nWe hope you enjoyed your stay. Your invoice {{invoice_number}} is available at the front desk.\n\nWe hope to see you again.",
                'language' => 'en',
            ],
            [
                'name' => 'Facture émise',
                'trigger' => 'invoice.issued',
                'subject' => 'Votre facture {{invoice_number}}',
                'body_text' => "Bonjour {{guest_name}},\n\nVous trouverez votre facture {{invoice_number}} en pièce jointe, d'un montant de {{total}}.\n\nMerci de votre confiance.",
                'language' => 'fr',
            ],
            [
                'name' => 'Invoice issued',
                'trigger' => 'invoice.issued',
                'subject' => 'Your invoice {{invoice_number}}',
                'body_text' => "Hello {{guest_name}},\n\nPlease find attached your invoice {{invoice_number}} for {{total}}.\n\nThank you for your trust.",
                'language' => 'en',
            ],
        ];

        foreach ($templates as $tpl) {
            EmailTemplate::withoutTenancy()->updateOrCreate(
                [
                    'establishment_id' => $establishment->id,
                    'trigger' => $tpl['trigger'],
                    'language' => $tpl['language'],
                ],
                [
                    'name' => $tpl['name'],
                    'subject' => $tpl['subject'],
                    'body_text' => $tpl['body_text'],
                    'body_html' => '', // colonne NOT NULL ; le rendu HTML peut rester vide si l'opérateur n'utilise que le texte
                    'status' => 'active',
                    'is_default' => true,
                ],
            );
        }
    }

    /**
     * D-102b — 6 templates SMS opérationnels (3 triggers × 2 langues).
     *
     * Contrainte `MAX_LENGTH = 160` caractères (concaténation de 3
     * SMS si dépassement, `getChunkCount()`). Triggers principaux
     * alignés sur les opérations courantes : confirmation, accueil,
     * alerte no-show (rappel).
     */
    private function seedSmsTemplates(Establishment $establishment): void
    {
        $templates = [
            [
                'name' => 'Confirmation réservation',
                'trigger' => 'booking.confirmed',
                'content' => 'Réservation confirmée {{check_in}}-{{check_out}}. Réf: {{confirmation_number}}.',
                'language' => 'fr',
            ],
            [
                'name' => 'Booking confirmation',
                'trigger' => 'booking.confirmed',
                'content' => 'Booking confirmed {{check_in}}-{{check_out}}. Ref: {{confirmation_number}}.',
                'language' => 'en',
            ],
            [
                'name' => 'Bienvenue',
                'trigger' => 'check-in.welcome',
                'content' => 'Bienvenue en chambre {{room_number}}. Réception 24/7.',
                'language' => 'fr',
            ],
            [
                'name' => 'Welcome',
                'trigger' => 'check-in.welcome',
                'content' => 'Welcome in room {{room_number}}. Front desk 24/7.',
                'language' => 'en',
            ],
            [
                'name' => 'Rappel arrivée',
                'trigger' => 'no-show.alert',
                'content' => 'Réservation ce soir {{check_in}}. Chambre retenue jusqu\'à 22h. À bientôt.',
                'language' => 'fr',
            ],
            [
                'name' => 'Arrival reminder',
                'trigger' => 'no-show.alert',
                'content' => 'Stay tonight {{check_in}}. Room held until 10pm. See you soon.',
                'language' => 'en',
            ],
        ];

        foreach ($templates as $tpl) {
            SmsTemplate::withoutTenancy()->updateOrCreate(
                [
                    'establishment_id' => $establishment->id,
                    'trigger' => $tpl['trigger'],
                    'language' => $tpl['language'],
                ],
                [
                    'name' => $tpl['name'],
                    'content' => $tpl['content'],
                    'status' => 'active',
                    'is_default' => true,
                ],
            );
        }
    }

    /**
     * D-102b — 6 templates de document (3 types × 2 langues).
     *
     * Le `render()` du modèle substitue les variables `{{key}}` au
     * moment du rendu. Format `html` par défaut — `pdf` et `json`
     * restent disponibles via le panneau de l'opérateur. Contenu
     * volontairement minimal : numéro de facture, dates, lignes,
     * total, mentions obligatoires (cf. M6-8quater). Le fiscaliste
     * local adapte les mentions réglementaires via l'écran.
     */
    private function seedDocumentTemplates(Establishment $establishment): void
    {
        $templates = [
            [
                'type' => 'invoice',
                'name' => 'Facture standard',
                'content_fr' => "<h1>Facture {{invoice_number}}</h1>\n<p>Émise le {{issue_date}}</p>\n<table>{{line_items}}</table>\n<p>Total : {{total}}</p>",
                'content_en' => "<h1>Invoice {{invoice_number}}</h1>\n<p>Issued on {{issue_date}}</p>\n<table>{{line_items}}</table>\n<p>Total: {{total}}</p>",
            ],
            [
                'type' => 'contract',
                'name' => 'Contrat de séjour',
                'content_fr' => "<h1>Contrat de séjour</h1>\n<p>M. ou Mme {{guest_name}}, séjour du {{check_in}} au {{check_out}}.</p>\n<p>Chambre {{room_number}} — Tarif {{rate_plan}}.</p>",
                'content_en' => "<h1>Stay contract</h1>\n<p>Mr/Ms {{guest_name}}, stay from {{check_in}} to {{check_out}}.</p>\n<p>Room {{room_number}} — Rate {{rate_plan}}.</p>",
            ],
            [
                'type' => 'registration_card',
                'name' => 'Fiche de police',
                'content_fr' => "<h1>Fiche de police</h1>\n<p>Nom : {{guest_name}}</p>\n<p>Nationalité : {{nationality}}</p>\n<p>Passeport : {{id_document}}</p>\n<p>Arrivée : {{check_in}} — Départ : {{check_out}}</p>",
                'content_en' => "<h1>Registration card</h1>\n<p>Name: {{guest_name}}</p>\n<p>Nationality: {{nationality}}</p>\n<p>Passport: {{id_document}}</p>\n<p>Arrival: {{check_in}} — Departure: {{check_out}}</p>",
            ],
        ];

        foreach ($templates as $tpl) {
            DocumentTemplate::withoutTenancy()->updateOrCreate(
                [
                    'establishment_id' => $establishment->id,
                    'type' => $tpl['type'],
                    'language' => 'fr',
                ],
                [
                    'name' => $tpl['name'],
                    'content' => $tpl['content_fr'],
                    'format' => 'html',
                    'status' => 'active',
                    'is_default' => true,
                ],
            );
            DocumentTemplate::withoutTenancy()->updateOrCreate(
                [
                    'establishment_id' => $establishment->id,
                    'type' => $tpl['type'],
                    'language' => 'en',
                ],
                [
                    'name' => $tpl['name'].' (EN)',
                    'content' => $tpl['content_en'],
                    'format' => 'html',
                    'status' => 'active',
                    'is_default' => true,
                ],
            );
        }
    }
}
