<?php

declare(strict_types=1);

namespace App\Domain\Identity\Enums;

/**
 * Catalogue fermé des rôles de périmètre établissement (exploitation).
 *
 * Source : `docs/02-architecture/permissions.md §4` + ADR-0031 +
 * D-021 (catalogue fermé affinable par retrait seulement).
 *
 * Invariants :
 *   - 21 rôles métier, mutuellement compatibles (un même
 *     utilisateur peut détenir plusieurs rôles dans le même
 *     établissement — fréquent dans les petites structures).
 *   - Catalogue fermé. Aucun rôle supplémentaire ne peut être
 *     créé pour un client précis (D-021).
 *   - Le slug est la clé en base (`roles.slug`). Le code ne doit
 *     JAMAIS employer le slug en clair — il référence l'enum.
 *   - Le rôle est TOUJOURS scopé à un `establishment_id`. Il ne
 *     donne aucun droit dans un autre établissement (P1, P4).
 *   - Le directeur d'établissement est désigné depuis le niveau
 *     groupe (D-020, G4) ; tous les autres rôles sont attribués
 *     depuis l'établissement.
 *   - Un rôle peut être affiné par retrait de permissions, jamais
 *     par ajout (D-021 §3, A4bis).
 */
enum EstablishmentRole: string
{
    // ─── Direction ─────────────────────────────────────────────────
    /** Direction générale de l'établissement. Désigné depuis le groupe (G4). */
    case DIRECTOR = 'director';

    /** Configuration locale, rattachements et rôles internes, terminaux, départements. */
    case ADMINISTRATOR = 'administrator';

    // ─── Réception ────────────────────────────────────────────────
    /** Réception + arbitrages courants et dérogations dans les limites paramétrées. */
    case HEAD_RECEPTIONIST = 'head_receptionist';

    /** Réservations, check-in/check-out, folio, encaissement, main courante. */
    case RECEPTIONIST = 'receptionist';

    /** Clôture de journée, contrôles de nuit, main courante. */
    case NIGHT_AUDITOR = 'night_auditor';

    // ─── Étages ────────────────────────────────────────────────────
    /** Planning de nettoyage, inspection qualité, remise en stock vendable. */
    case HOUSEKEEPER_LEAD = 'housekeeper_lead';

    /** Mise à jour du statut des chambres, signalement d'anomalies, relevé minibar. */
    case HOUSEKEEPER = 'housekeeper';

    // ─── Technique ─────────────────────────────────────────────────
    /** Tickets de maintenance, planification préventive, blocage de chambre. */
    case MAINTENANCE_LEAD = 'maintenance_lead';

    /** Exécution et clôture des interventions. */
    case MAINTENANCE_AGENT = 'maintenance_agent';

    // ─── Restauration ──────────────────────────────────────────────
    /** Point de vente + annulations, remises, cartes et menus. */
    case POS_LEAD = 'pos_lead';

    /** Point de vente : ouverture de vente, commande, encaissement, report sur folio. */
    case SERVER = 'server';

    // ─── Finance ───────────────────────────────────────────────────
    /** Comptabilité + validations financières sensibles (limites de crédit, passage en perte). */
    case FINANCE_DIRECTOR = 'finance_director';

    /** Facturation, comptabilité, city ledger, créances, rapprochements. */
    case ACCOUNTANT = 'accountant';

    /** Ouverture et fermeture de caisse, contrôle, déclaration d'écart. */
    case CASHIER = 'cashier';

    // ─── Commerce ──────────────────────────────────────────────────
    /** Grilles tarifaires, yield, promotions, rate shopping. */
    case REVENUE_MANAGER = 'revenue_manager';

    /** Partenaires B2B, contrats, devis, pipeline, allotements. */
    case SALES = 'sales';

    // ─── Approvisionnement ─────────────────────────────────────────
    /** Stocks, magasins, inventaires, seuils. */
    case STORES_MANAGER = 'stores_manager';

    /** Demandes d'achat, bons de commande, réception, rapprochement fournisseur. */
    case PURCHASING_MANAGER = 'purchasing_manager';

    // ─── Support interne ────────────────────────────────────────────
    /** Dossiers, plannings, congés, présence, éléments variables de paie. */
    case HR_MANAGER = 'hr_manager';

    /** Réclamations, enquêtes de satisfaction, réputation, gestes commerciaux. */
    case QUALITY_MANAGER = 'quality_manager';

    /** Incidents de sécurité, accès physiques, objets trouvés. */
    case SECURITY_MANAGER = 'security_manager';

    // ─── Rôles complémentaires (catalogue étendu) ─────────────────
    /** Chef de réception — slug FR alternatif de HEAD_RECEPTIONIST. */
    case CHEF_DE_RECEPTION = 'chef_de_reception';

    /** Responsable de point de vente — slug FR alternatif de POS_LEAD. */
    case RESPONSABLE_POINT_DE_VENTE = 'responsable_point_de_vente';

    /** Directeur financier — slug FR alternatif de FINANCE_DIRECTOR. */
    case DIRECTEUR_FINANCIER = 'directeur_financier';

    /** Responsable qualité — slug FR alternatif de QUALITY_MANAGER. */
    case RESPONSABLE_QUALITE = 'responsable_qualite';

    /**
     * Catalogue complet des rôles établissement sous forme stable.
     * Utilisé par les seeders et l'UI d'attribution de rôles.
     *
     * @return list<self>
     */
    public static function catalog(): array
    {
        return [
            self::DIRECTOR,
            self::ADMINISTRATOR,
            self::HEAD_RECEPTIONIST,
            self::RECEPTIONIST,
            self::NIGHT_AUDITOR,
            self::HOUSEKEEPER_LEAD,
            self::HOUSEKEEPER,
            self::MAINTENANCE_LEAD,
            self::MAINTENANCE_AGENT,
            self::POS_LEAD,
            self::SERVER,
            self::FINANCE_DIRECTOR,
            self::ACCOUNTANT,
            self::CASHIER,
            self::REVENUE_MANAGER,
            self::SALES,
            self::STORES_MANAGER,
            self::PURCHASING_MANAGER,
            self::HR_MANAGER,
            self::QUALITY_MANAGER,
            self::SECURITY_MANAGER,
            self::CHEF_DE_RECEPTION,
            self::RESPONSABLE_POINT_DE_VENTE,
            self::DIRECTEUR_FINANCIER,
            self::RESPONSABLE_QUALITE,
        ];
    }

    /**
     * ADR-0059/D-076 — un rôle protégé n'est jamais forkable : il
     * détient déjà tout le catalogue de permissions du périmètre, et
     * reste la seule garantie qu'un établissement conserve un compte
     * pouvant tout faire, quelle que soit la personnalisation des
     * autres rôles.
     */
    public function isProtected(): bool
    {
        return match ($this) {
            self::DIRECTOR, self::ADMINISTRATOR => true,
            default => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::DIRECTOR => 'Directeur d\'établissement',
            self::ADMINISTRATOR => 'Administrateur d\'établissement',
            self::HEAD_RECEPTIONIST => 'Chef de réception',
            self::RECEPTIONIST => 'Réceptionniste',
            self::NIGHT_AUDITOR => 'Night auditor',
            self::HOUSEKEEPER_LEAD => 'Gouvernante',
            self::HOUSEKEEPER => 'Agent d\'étage',
            self::MAINTENANCE_LEAD => 'Responsable technique',
            self::MAINTENANCE_AGENT => 'Agent de maintenance',
            self::POS_LEAD => 'Responsable de point de vente',
            self::SERVER => 'Serveur / barman',
            self::FINANCE_DIRECTOR => 'Directeur financier',
            self::ACCOUNTANT => 'Comptable',
            self::CASHIER => 'Caissier',
            self::REVENUE_MANAGER => 'Revenue manager',
            self::SALES => 'Commercial',
            self::STORES_MANAGER => 'Économe / responsable stock',
            self::PURCHASING_MANAGER => 'Responsable achats',
            self::HR_MANAGER => 'Responsable RH établissement',
            self::QUALITY_MANAGER => 'Responsable qualité',
            self::SECURITY_MANAGER => 'Responsable sécurité',
            self::CHEF_DE_RECEPTION => 'Chef de réception',
            self::RESPONSABLE_POINT_DE_VENTE => 'Responsable de point de vente',
            self::DIRECTEUR_FINANCIER => 'Directeur financier',
            self::RESPONSABLE_QUALITE => 'Responsable qualité',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::DIRECTOR => 'Direction générale de l\'établissement. Désigné depuis le groupe (G4, D-020).',
            self::ADMINISTRATOR => 'Configuration locale, rattachements et rôles internes, terminaux, départements.',
            self::HEAD_RECEPTIONIST => 'Réception + arbitrages courants et dérogations dans les limites paramétrées.',
            self::RECEPTIONIST => 'Réservations, check-in/check-out, folio, encaissement, main courante.',
            self::NIGHT_AUDITOR => 'Clôture de journée, contrôles de nuit, main courante.',
            self::HOUSEKEEPER_LEAD => 'Planning de nettoyage, inspection qualité, remise en stock vendable.',
            self::HOUSEKEEPER => 'Mise à jour du statut des chambres, signalement d\'anomalies, relevé minibar.',
            self::MAINTENANCE_LEAD => 'Tickets de maintenance, planification préventive, blocage de chambre.',
            self::MAINTENANCE_AGENT => 'Exécution et clôture des interventions.',
            self::POS_LEAD => 'Point de vente + annulations, remises, cartes et menus.',
            self::SERVER => 'Point de vente : ouverture de vente, commande, encaissement, report sur folio.',
            self::FINANCE_DIRECTOR => 'Comptabilité + validations financières sensibles (limites de crédit, passage en perte).',
            self::ACCOUNTANT => 'Facturation, comptabilité, city ledger, créances, rapprochements.',
            self::CASHIER => 'Ouverture et fermeture de caisse, contrôle, déclaration d\'écart.',
            self::REVENUE_MANAGER => 'Grilles tarifaires, yield, promotions, rate shopping.',
            self::SALES => 'Partenaires B2B, contrats, devis, pipeline, allotements.',
            self::STORES_MANAGER => 'Stocks, magasins, inventaires, seuils.',
            self::PURCHASING_MANAGER => 'Demandes d\'achat, bons de commande, réception, rapprochement fournisseur.',
            self::HR_MANAGER => 'Dossiers, plannings, congés, présence, éléments variables de paie.',
            self::QUALITY_MANAGER => 'Réclamations, enquêtes de satisfaction, réputation, gestes commerciaux.',
            self::SECURITY_MANAGER => 'Incidents de sécurité, accès physiques, objets trouvés.',
            self::CHEF_DE_RECEPTION => 'Réception + arbitrages courants et dérogations dans les limites paramétrées. (slug FR alternatif de HEAD_RECEPTIONIST)',
            self::RESPONSABLE_POINT_DE_VENTE => 'Point de vente + annulations, remises, cartes et menus. (slug FR alternatif de POS_LEAD)',
            self::DIRECTEUR_FINANCIER => 'Comptabilité + validations financières sensibles (limites de crédit, passage en perte). (slug FR alternatif de FINANCE_DIRECTOR)',
            self::RESPONSABLE_QUALITE => 'Réclamations, enquêtes de satisfaction, réputation, gestes commerciaux. (slug FR alternatif de QUALITY_MANAGER)',
        };
    }

    /**
     * Le rôle peut-il attribuer d'autres rôles établissement ?
     * (G2 — nul ne peut accorder hors de son périmètre.)
     */
    public function canGrantEstablishmentRoles(): bool
    {
        return in_array($this, [
            self::DIRECTOR,
            self::ADMINISTRATOR,
        ], true);
    }

    /**
     * Le rôle peut-il modifier la configuration locale (taxes,
     * politiques, modèles, seuils) ?
     */
    public function canConfigureEstablishment(): bool
    {
        return in_array($this, [
            self::DIRECTOR,
            self::ADMINISTRATOR,
        ], true);
    }
}
