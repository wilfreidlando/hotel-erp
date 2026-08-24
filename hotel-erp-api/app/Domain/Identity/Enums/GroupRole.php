<?php

declare(strict_types=1);

namespace App\Domain\Identity\Enums;

/**
 * Catalogue fermé des rôles de périmètre groupe (siège client).
 *
 * Source : `docs/02-architecture/permissions.md §4` + ADR-0031 +
 * D-021 (catalogue fermé affinable par retrait seulement).
 *
 * Invariants :
 *   - Cinq rôles, mutuellement compatibles : un même utilisateur
 *     peut détenir plusieurs rôles groupe dans le même groupe
 *     (cumul fréquent dans les petits groupes — le responsable
 *     de groupe est aussi contrôleur de gestion).
 *   - Catalogue fermé. Aucun rôle groupe supplémentaire ne peut
 *     être créé pour un client précis (D-021).
 *   - Le slug est la clé en base (`user_groups.role_slug`). Le
 *     code ne doit JAMAIS employer le slug en clair — il référence
 *     l'enum.
 *   - Le rôle est TOUJOURS scopé à un `group_id`. Il ne donne
 *     aucun droit d'exploitation dans un établissement (P4,
 *     permissions §2).
 */
enum GroupRole: string
{
    /** Administrateur du groupe : souscription, marques, création d'établissements, désignation des directeurs, publication des modèles. */
    case GROUP_ADMIN = 'group_admin';

    /** Consolidation financière et comparatifs inter-établissements. Aucun droit d'administration. */
    case GROUP_CONTROLLER = 'group_controller';

    /** Consolidation commerciale et tarifaire, comparatifs de performance. Aucun droit de modification tarifaire dans un établissement. */
    case GROUP_REVENUE_MANAGER = 'group_revenue_manager';

    /** Référentiel RH groupe, collaborateurs mutualisés, consolidation des effectifs. */
    case GROUP_HR_MANAGER = 'group_hr_manager';

    /** Consultation seule des tableaux de bord groupe. Actionnariat, audit externe, direction non opérationnelle. */
    case GROUP_AUDITOR = 'group_auditor';

    // ─── Rôles complémentaires (catalogue étendu) ─────────────────
    /** Contrôleur de gestion groupe — slug FR alternatif de GROUP_CONTROLLER. */
    case CONTROLEUR_GESTION_GROUPE = 'controleur_gestion_groupe';

    /** Revenue manager groupe — slug FR alternatif de GROUP_REVENUE_MANAGER. */
    case REVENUE_MANAGER_GROUPE = 'revenue_manager_groupe';

    /** Responsable RH groupe — slug FR alternatif de GROUP_HR_MANAGER. */
    case RESPONSABLE_RH_GROUPE = 'responsable_rh_groupe';

    /** Lecteur consolidé — slug FR alternatif de GROUP_AUDITOR. */
    case LECTEUR_CONSOLIDE = 'lecteur_consolide';

    /**
     * ADR-0059/D-076 — un rôle protégé n'est jamais forkable : il
     * détient déjà tout le catalogue de permissions du périmètre, et
     * reste la seule garantie qu'un groupe conserve un compte pouvant
     * tout faire, quelle que soit la personnalisation des autres
     * rôles.
     */
    public function isProtected(): bool
    {
        return $this === self::GROUP_ADMIN;
    }

    public function label(): string
    {
        return match ($this) {
            self::GROUP_ADMIN => 'Responsable de groupe',
            self::GROUP_CONTROLLER => 'Contrôleur de gestion groupe',
            self::GROUP_REVENUE_MANAGER => 'Revenue manager groupe',
            self::GROUP_HR_MANAGER => 'Responsable RH groupe',
            self::GROUP_AUDITOR => 'Lecteur consolidé',
            self::CONTROLEUR_GESTION_GROUPE => 'Contrôleur de gestion groupe',
            self::REVENUE_MANAGER_GROUPE => 'Revenue manager groupe',
            self::RESPONSABLE_RH_GROUPE => 'Responsable RH groupe',
            self::LECTEUR_CONSOLIDE => 'Lecteur consolidé',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::GROUP_ADMIN => 'Souscription, marques, création d\'établissements dans le quota, rattachements groupe, désignation des directeurs d\'établissement, publication des modèles groupe.',
            self::GROUP_CONTROLLER => 'Consolidation financière, comparatifs inter-établissements. Aucun droit d\'administration ni de modification tarifaire.',
            self::GROUP_REVENUE_MANAGER => 'Consolidation commerciale et tarifaire, comparatifs de performance. Lecture seule des grilles tarifaires.',
            self::GROUP_HR_MANAGER => 'Référentiel RH groupe, collaborateurs mutualisés, consolidation des effectifs.',
            self::GROUP_AUDITOR => 'Consultation seule des tableaux de bord groupe. Descend jusqu\'à l\'établissement (D-019), jamais au nominatif.',
            self::CONTROLEUR_GESTION_GROUPE => 'Consolidation financière, comparatifs inter-établissements. (slug FR alternatif de GROUP_CONTROLLER)',
            self::REVENUE_MANAGER_GROUPE => 'Consolidation commerciale et tarifaire, comparatifs de performance. (slug FR alternatif de GROUP_REVENUE_MANAGER)',
            self::RESPONSABLE_RH_GROUPE => 'Référentiel RH groupe, collaborateurs mutualisés. (slug FR alternatif de GROUP_HR_MANAGER)',
            self::LECTEUR_CONSOLIDE => 'Consultation seule des tableaux de bord groupe. (slug FR alternatif de GROUP_AUDITOR)',
        };
    }

    /**
     * Le rôle peut-il attribuer d'autres rôles groupe ?
     * (G2 — nul ne peut accorder hors de son périmètre, sauf cas
     *  documentés.)
     */
    public function canGrantGroupRoles(): bool
    {
        return $this === self::GROUP_ADMIN;
    }

    /**
     * Catalogue des rôles groupe sous forme de liste stable.
     *
     * @return list<self>
     */
    public static function catalog(): array
    {
        return [
            self::GROUP_ADMIN,
            self::GROUP_CONTROLLER,
            self::GROUP_REVENUE_MANAGER,
            self::GROUP_HR_MANAGER,
            self::GROUP_AUDITOR,
            self::CONTROLEUR_GESTION_GROUPE,
            self::REVENUE_MANAGER_GROUPE,
            self::RESPONSABLE_RH_GROUPE,
            self::LECTEUR_CONSOLIDE,
        ];
    }
}
