<?php

declare(strict_types=1);

namespace App\Domain\Identity\Enums;

use App\Domain\Identity\Enums\RoleScope as Scope;

/**
 * Catalogue complet des permissions atomiques du système.
 *
 * Source : ADR-0032 (RBAC granulaire) + D-021 (catalogue fermé
 * affinable par retrait) + A5 (nom de permission stable à vie).
 *
 * Convention de nommage (A5) :
 *   `<périmètre>.<module>.<objet>.<action>`
 *   exemples : `establishment.reservation.cancel`
 *              `group.establishment.create`
 *              `platform.subscription.suspend`
 *
 * Invariants :
 *   - Le périmètre est **dérivé du slug** (préfixe) — l'enum
 *     expose `scope()` pour cohérence.
 *   - `isSensitive` true ⇒ journalisation renforcée (A7) et
 *     potentiellement MFA + seuil de validation.
 *   - `defaultInRoles` liste les rôles catalogue dans lesquels
 *     la permission est incluse par défaut. Une permission peut
 *     être dans zéro rôle catalogue si elle est volontairement
 *     vide (ex. niche pour rôle custom futur).
 *   - Le nom du slug est **stable à vie**. On n'en change pas
 *     le sens : on en crée un nouveau et on retire l'ancien.
 *
 * L'enum est la **source unique** de la table `permissions`. Le
 * seeder lit l'enum et synchronise la table.
 */
enum Permission: string
{
    // ═══════════════════════════════════════════════════════════════
    //  PLATEFORME — Super Admin
    //  Périmètre : platform · Module : groups / clients
    // ═══════════════════════════════════════════════════════════════
    case PLATFORM_GROUP_READ = 'platform.group.read';
    case PLATFORM_GROUP_LIST = 'platform.group.list';
    case PLATFORM_GROUP_UPDATE = 'platform.group.update';
    case PLATFORM_GROUP_SUSPEND = 'platform.group.suspend';
    case PLATFORM_GROUP_REACTIVATE = 'platform.group.reactivate';
    case PLATFORM_GROUP_CREATE_VALIDATION = 'platform.group.create_validation';
    // PLATFORM_GROUP_IMPERSONATE retirée (D-045) — l'éditeur n'a plus
    // aucun mécanisme d'accès à l'exploitation d'un établissement,
    // encadré ou non. Voir ScopeToCurrentEstablishment.

    // Plateforme · souscriptions / plans
    case PLATFORM_PLAN_CREATE = 'platform.plan.create';
    case PLATFORM_PLAN_READ = 'platform.plan.read';
    case PLATFORM_PLAN_UPDATE = 'platform.plan.update';
    case PLATFORM_PLAN_DELETE = 'platform.plan.delete';
    case PLATFORM_SUBSCRIPTION_READ = 'platform.subscription.read';
    case PLATFORM_SUBSCRIPTION_SUSPEND = 'platform.subscription.suspend';
    case PLATFORM_SUBSCRIPTION_REACTIVATE = 'platform.subscription.reactivate';
    case PLATFORM_SUBSCRIPTION_INVOICE_READ = 'platform.subscription.invoice.read';
    // D-046/ADR-0037, chantier 15 lot 6 — la facturation SaaS
    // devient un vrai cycle géré (génération manuelle, changement de
    // statut, avoir), distinct de la lecture seule.
    case PLATFORM_SUBSCRIPTION_INVOICE_MANAGE = 'platform.subscription.invoice.manage';
    case PLATFORM_SUBSCRIPTION_EXPORT_LEDGER = 'platform.subscription.export_ledger';

    // Plateforme · équipe éditeur
    case PLATFORM_TEAM_INVITE = 'platform.team.invite';
    case PLATFORM_TEAM_LIST = 'platform.team.list';
    case PLATFORM_TEAM_UPDATE_ROLE = 'platform.team.update_role';
    case PLATFORM_TEAM_REVOKE = 'platform.team.revoke';

    // Plateforme · support
    case PLATFORM_SUPPORT_TICKET_READ = 'platform.support.ticket.read';
    case PLATFORM_SUPPORT_TICKET_REPLY = 'platform.support.ticket.reply';
    case PLATFORM_SUPPORT_TICKET_CHANGE_STATUS = 'platform.support.ticket.change_status';
    // PLATFORM_SUPPORT_GRANT_ACCESS / PLATFORM_SUPPORT_REVOKE_ACCESS
    // retirées (D-045) — l'éditeur n'a plus aucun mécanisme d'accès
    // à l'exploitation d'un établissement, encadré ou non.
    case PLATFORM_AUDIT_LOG_READ = 'platform.audit_log.read';

    // Plateforme · configuration globale
    case PLATFORM_CONFIG_READ = 'platform.config.read';
    case PLATFORM_CONFIG_UPDATE = 'platform.config.update';

    // Plateforme · rôles (D-046, ADR-0037 — RBAC dynamique composable)
    case PLATFORM_ROLE_CREATE = 'platform.role.create';
    case PLATFORM_ROLE_READ = 'platform.role.read';
    case PLATFORM_ROLE_UPDATE = 'platform.role.update';
    case PLATFORM_ROLE_DELETE = 'platform.role.delete';

    // ═══════════════════════════════════════════════════════════════
    //  GROUPE — siège client
    //  Périmètre : group · Module : établissements / marques
    // ═══════════════════════════════════════════════════════════════
    case GROUP_ESTABLISHMENT_CREATE = 'group.establishment.create';
    case GROUP_ESTABLISHMENT_READ = 'group.establishment.read';
    case GROUP_ESTABLISHMENT_LIST = 'group.establishment.list';
    case GROUP_ESTABLISHMENT_UPDATE = 'group.establishment.update';
    case GROUP_ESTABLISHMENT_ARCHIVE = 'group.establishment.archive';
    case GROUP_ESTABLISHMENT_RESTORE = 'group.establishment.restore';
    case GROUP_ESTABLISHMENT_DESIGNATE_DIRECTOR = 'group.establishment.designate_director';
    // Chantier 7 (23 août 2026) — GR-É14bis : GR-4bis (§7 de la fiche
    // niveau groupe) prévoit explicitement « désignation et
    // révocation » d'un directeur ; seule la désignation existait.
    case GROUP_ESTABLISHMENT_REVOKE_DIRECTOR = 'group.establishment.revoke_director';

    case GROUP_BRAND_CREATE = 'group.brand.create';
    case GROUP_BRAND_READ = 'group.brand.read';
    case GROUP_BRAND_UPDATE = 'group.brand.update';
    case GROUP_BRAND_DELETE = 'group.brand.delete';
    case GROUP_BRAND_PUBLISH_MODEL = 'group.brand.publish_model';

    // Groupe · contrats-cadres B2B
    case GROUP_CONTRACT_CREATE = 'group.contract.create';
    case GROUP_CONTRACT_READ = 'group.contract.read';
    case GROUP_CONTRACT_UPDATE = 'group.contract.update';
    case GROUP_CONTRACT_DELETE = 'group.contract.delete';

    // Groupe · RH groupe / collaborateurs mutualisés
    case GROUP_MEMBER_INVITE = 'group.member.invite';
    case GROUP_MEMBER_LIST = 'group.member.list';
    case GROUP_MEMBER_UPDATE_ROLE = 'group.member.update_role';
    case GROUP_MEMBER_REVOKE = 'group.member.revoke';

    // Groupe · annuaire de correspondance (D-009)
    case GROUP_DIRECTORY_PROPOSE_MATCH = 'group.directory.propose_match';
    case GROUP_DIRECTORY_VALIDATE_MATCH = 'group.directory.validate_match';
    case GROUP_DIRECTORY_READ = 'group.directory.read';

    // Groupe · souscription côté client
    case GROUP_SUBSCRIPTION_READ = 'group.subscription.read';
    case GROUP_SUBSCRIPTION_CHANGE_PLAN = 'group.subscription.change_plan';
    case GROUP_SUBSCRIPTION_CANCEL = 'group.subscription.cancel';

    // Groupe · consolidation / BI
    case GROUP_DASHBOARD_VIEW = 'group.dashboard.view';
    case GROUP_DASHBOARD_EXPORT = 'group.dashboard.export';

    // Groupe · rôle custom (D-021)
    case GROUP_ROLE_CREATE = 'group.role.create';
    case GROUP_ROLE_READ = 'group.role.read';
    case GROUP_ROLE_UPDATE = 'group.role.update';
    case GROUP_ROLE_DELETE = 'group.role.delete';

    // ═══════════════════════════════════════════════════════════════
    //  ÉTABLISSEMENT — exploitation
    //  Périmètre : establishment · Module : chambres / séjours
    // ═══════════════════════════════════════════════════════════════
    case ESTABLISHMENT_ROOM_READ = 'establishment.room.read';
    case ESTABLISHMENT_ROOM_LIST = 'establishment.room.list';
    case ESTABLISHMENT_ROOM_UPDATE = 'establishment.room.update';
    case ESTABLISHMENT_ROOM_CHANGE_STATUS = 'establishment.room.change_status';
    case ESTABLISHMENT_ROOM_ASSIGN = 'establishment.room.assign';
    case ESTABLISHMENT_ROOM_BLOCK = 'establishment.room.block';

    case ESTABLISHMENT_RESERVATION_READ = 'establishment.reservation.read';
    case ESTABLISHMENT_RESERVATION_LIST = 'establishment.reservation.list';
    case ESTABLISHMENT_RESERVATION_CREATE = 'establishment.reservation.create';
    case ESTABLISHMENT_RESERVATION_UPDATE = 'establishment.reservation.update';
    case ESTABLISHMENT_RESERVATION_CONFIRM = 'establishment.reservation.confirm';
    case ESTABLISHMENT_RESERVATION_CANCEL = 'establishment.reservation.cancel';
    case ESTABLISHMENT_RESERVATION_NO_SHOW = 'establishment.reservation.no_show';
    case ESTABLISHMENT_RESERVATION_EXTEND = 'establishment.reservation.extend';
    case ESTABLISHMENT_RESERVATION_TRANSFER = 'establishment.reservation.transfer';
    case ESTABLISHMENT_RESERVATION_TAKE_GUARANTEE = 'establishment.reservation.take_guarantee';
    case ESTABLISHMENT_RESERVATION_CHECK_IN = 'establishment.reservation.check_in';
    case ESTABLISHMENT_RESERVATION_CHECK_OUT = 'establishment.reservation.check_out';
    case ESTABLISHMENT_RESERVATION_APPLY_OVERRIDE = 'establishment.reservation.apply_override';

    case ESTABLISHMENT_GUEST_READ = 'establishment.guest.read';
    case ESTABLISHMENT_GUEST_LIST = 'establishment.guest.list';
    case ESTABLISHMENT_GUEST_CREATE = 'establishment.guest.create';
    case ESTABLISHMENT_GUEST_UPDATE = 'establishment.guest.update';
    case ESTABLISHMENT_GUEST_BLACKLIST = 'establishment.guest.blacklist';
    case ESTABLISHMENT_GUEST_LIFT_BLACKLIST = 'establishment.guest.lift_blacklist';
    case ESTABLISHMENT_GUEST_MERGE = 'establishment.guest.merge';
    case ESTABLISHMENT_GUEST_UNMERGE = 'establishment.guest.unmerge';
    case ESTABLISHMENT_GUEST_EXPORT_PII = 'establishment.guest.export_pii';

    case ESTABLISHMENT_FOLIO_READ = 'establishment.folio.read';
    case ESTABLISHMENT_FOLIO_IMPUTE = 'establishment.folio.impute';
    case ESTABLISHMENT_FOLIO_CLOSE = 'establishment.folio.close';
    case ESTABLISHMENT_FOLIO_SPLIT = 'establishment.folio.split';

    case ESTABLISHMENT_INVOICE_READ = 'establishment.invoice.read';
    case ESTABLISHMENT_INVOICE_ISSUE = 'establishment.invoice.issue';
    case ESTABLISHMENT_INVOICE_DOWNLOAD_PDF = 'establishment.invoice.download_pdf';
    case ESTABLISHMENT_INVOICE_CREDIT_NOTE = 'establishment.invoice.credit_note';

    case ESTABLISHMENT_PAYMENT_RECORD = 'establishment.payment.record';
    case ESTABLISHMENT_PAYMENT_REFUND = 'establishment.payment.refund';
    case ESTABLISHMENT_PAYMENT_RECEIVABLE_LIST = 'establishment.payment.receivable.list';
    case ESTABLISHMENT_PAYMENT_RECEIVABLE_REMIND = 'establishment.payment.receivable.remind';
    case ESTABLISHMENT_PAYMENT_RECEIVABLE_WRITE_OFF = 'establishment.payment.receivable.write_off';

    // Établissement · POS
    case ESTABLISHMENT_POS_OPEN_SALE = 'establishment.pos.open_sale';
    case ESTABLISHMENT_POS_ADD_LINE = 'establishment.pos.add_line';
    case ESTABLISHMENT_POS_VOID_LINE = 'establishment.pos.void_line';
    case ESTABLISHMENT_POS_SETTLE = 'establishment.pos.settle';
    case ESTABLISHMENT_POS_TRANSFER_TO_FOLIO = 'establishment.pos.transfer_to_folio';
    case ESTABLISHMENT_POS_CANCEL_SALE = 'establishment.pos.cancel_sale';
    case ESTABLISHMENT_POS_APPLY_ADJUSTMENT = 'establishment.pos.apply_adjustment';

    // Établissement · caisse
    case ESTABLISHMENT_CASHIER_OPEN_SESSION = 'establishment.cashier.open_session';
    case ESTABLISHMENT_CASHIER_CLOSE_SESSION = 'establishment.cashier.close_session';
    case ESTABLISHMENT_CASHIER_DECLARE_GAP = 'establishment.cashier.declare_gap';
    case ESTABLISHMENT_CASHIER_Z_REPORT = 'establishment.cashier.z_report';

    // Établissement · housekeeping
    case ESTABLISHMENT_HOUSEKEEPING_READ = 'establishment.housekeeping.read';
    case ESTABLISHMENT_HOUSEKEEPING_PLAN = 'establishment.housekeeping.plan';
    case ESTABLISHMENT_HOUSEKEEPING_ASSIGN = 'establishment.housekeeping.assign';
    case ESTABLISHMENT_HOUSEKEEPING_INSPECT = 'establishment.housekeeping.inspect';
    case ESTABLISHMENT_HOUSEKEEPING_REJECT = 'establishment.housekeeping.reject';

    // Établissement · maintenance
    case ESTABLISHMENT_MAINTENANCE_READ = 'establishment.maintenance.read';
    case ESTABLISHMENT_MAINTENANCE_CREATE = 'establishment.maintenance.create';
    case ESTABLISHMENT_MAINTENANCE_RESOLVE = 'establishment.maintenance.resolve';
    case ESTABLISHMENT_MAINTENANCE_CLOSE = 'establishment.maintenance.close';

    // Établissement · minibar / services
    case ESTABLISHMENT_MINIBAR_DECLARE = 'establishment.minibar.declare';
    case ESTABLISHMENT_ROOM_SERVICE_CREATE = 'establishment.room_service.create';
    case ESTABLISHMENT_SPA_BOOK = 'establishment.spa.book';

    // Établissement · configuration locale
    case ESTABLISHMENT_CONFIG_READ = 'establishment.config.read';
    case ESTABLISHMENT_CONFIG_UPDATE = 'establishment.config.update';

    // Établissement · tableau de bord local (M40 local)
    case ESTABLISHMENT_DASHBOARD_VIEW = 'establishment.dashboard.view';
    case ESTABLISHMENT_TAX_UPDATE = 'establishment.tax.update';
    case ESTABLISHMENT_POLICY_UPDATE = 'establishment.policy.update';
    case ESTABLISHMENT_RATE_UPDATE = 'establishment.rate.update';
    case ESTABLISHMENT_DOCUMENT_TEMPLATE_UPDATE = 'establishment.document_template.update';

    // Établissement · documents (M39)
    case ESTABLISHMENT_DOCUMENT_READ = 'establishment.document.read';
    case ESTABLISHMENT_DOCUMENT_LIST = 'establishment.document.list';
    case ESTABLISHMENT_DOCUMENT_CREATE = 'establishment.document.create';
    case ESTABLISHMENT_DOCUMENT_ARCHIVE = 'establishment.document.archive';
    case ESTABLISHMENT_DOCUMENT_DOWNLOAD = 'establishment.document.download';
    case ESTABLISHMENT_DOCUMENT_VIEW_SENSITIVE = 'establishment.document.view-sensitive';
    case ESTABLISHMENT_DOCUMENT_ANONYMISE = 'establishment.document.anonymise';

    // Établissement · médias polymorphiques (Phase 1)
    // Service unique consommé par M2 Room, M3 RoomCategory, M34 Product,
    // M16 Maintenance, M39 Document, M1 Establishment, M4 User, etc.
    case ESTABLISHMENT_MEDIA_READ = 'establishment.media.read';
    case ESTABLISHMENT_MEDIA_WRITE = 'establishment.media.write';
    case ESTABLISHMENT_MEDIA_DELETE = 'establishment.media.delete';

    // Établissement · stocks
    case ESTABLISHMENT_INVENTORY_READ = 'establishment.inventory.read';
    case ESTABLISHMENT_INVENTORY_MOVE = 'establishment.inventory.move';
    case ESTABLISHMENT_INVENTORY_TRANSFER = 'establishment.inventory.transfer';
    case ESTABLISHMENT_INVENTORY_COUNT = 'establishment.inventory.count';

    // Établissement · achats
    case ESTABLISHMENT_PURCHASING_REQUEST = 'establishment.purchasing.request';
    case ESTABLISHMENT_PURCHASING_APPROVE = 'establishment.purchasing.approve';
    case ESTABLISHMENT_PURCHASING_RECEIVE = 'establishment.purchasing.receive';
    case ESTABLISHMENT_PURCHASING_THREE_WAY_MATCH = 'establishment.purchasing.three_way_match';
    case ESTABLISHMENT_PURCHASING_PAY = 'establishment.purchasing.pay';

    // Établissement · partenaires B2B et compte débiteur (M12)
    case ESTABLISHMENT_PARTNER_LIST = 'establishment.partner.list';
    case ESTABLISHMENT_PARTNER_READ = 'establishment.partner.read';
    case ESTABLISHMENT_PARTNER_CREATE = 'establishment.partner.create';
    case ESTABLISHMENT_PARTNER_UPDATE = 'establishment.partner.update';
    case ESTABLISHMENT_PARTNER_CONTRACT_LIST = 'establishment.partner_contract.list';
    case ESTABLISHMENT_PARTNER_CONTRACT_CREATE = 'establishment.partner_contract.create';
    case ESTABLISHMENT_PARTNER_CONTRACT_UPDATE = 'establishment.partner_contract.update';

    // Établissement · comptabilité
    case ESTABLISHMENT_ACCOUNTING_READ = 'establishment.accounting.read';
    case ESTABLISHMENT_ACCOUNTING_POST = 'establishment.accounting.post';
    case ESTABLISHMENT_ACCOUNTING_EXPORT_FEC = 'establishment.accounting.export_fec';

    // Établissement · personnel (admin local)
    case ESTABLISHMENT_USER_LIST = 'establishment.user.list';
    case ESTABLISHMENT_USER_INVITE = 'establishment.user.invite';
    case ESTABLISHMENT_USER_UPDATE = 'establishment.user.update';
    case ESTABLISHMENT_USER_REVOKE = 'establishment.user.revoke';
    case ESTABLISHMENT_TERMINAL_ENROLL = 'establishment.terminal.enroll';
    case ESTABLISHMENT_TERMINAL_REVOKE = 'establishment.terminal.revoke';

    // Établissement · rôle custom (D-021)
    case ESTABLISHMENT_ROLE_CREATE = 'establishment.role.create';
    case ESTABLISHMENT_ROLE_READ = 'establishment.role.read';
    case ESTABLISHMENT_ROLE_UPDATE = 'establishment.role.update';
    case ESTABLISHMENT_ROLE_DELETE = 'establishment.role.delete';

    // Établissement · override par utilisateur (D-021 §3)
    case ESTABLISHMENT_PERMISSION_OVERRIDE = 'establishment.permission.override';

    // Établissement · audit
    case ESTABLISHMENT_AUDIT_LOG_READ = 'establishment.audit_log.read';

    // ═══════════════════════════════════════════════════════════════
    //  Helpers
    // ═══════════════════════════════════════════════════════════════

    /**
     * Périmètre dérivé du slug. Toute permission commence par
     * `platform.`, `group.` ou `establishment.`.
     */
    public function scope(): RoleScope
    {
        return match (true) {
            str_starts_with($this->value, 'platform.') => RoleScope::PLATFORM,
            str_starts_with($this->value, 'group.') => RoleScope::GROUP,
            str_starts_with($this->value, 'establishment.') => RoleScope::ESTABLISHMENT,
            default => throw new \LogicException("Permission {$this->value} : périmètre non détectable."),
        };
    }

    /**
     * Module (deuxième segment du slug).
     *   `establishment.reservation.cancel` → `reservation`
     */
    public function module(): string
    {
        $segments = explode('.', $this->value);
        if (count($segments) < 3) {
            throw new \LogicException("Permission {$this->value} : module non détectable.");
        }

        return $segments[1];
    }

    /**
     * Objet (troisième segment).
     */
    public function object(): string
    {
        $segments = explode('.', $this->value);
        if (count($segments) < 4) {
            throw new \LogicException("Permission {$this->value} : objet non détectable.");
        }

        return $segments[2];
    }

    /**
     * Action (dernier segment).
     */
    public function action(): string
    {
        $segments = explode('.', $this->value);

        return end($segments);
    }

    /**
     * Regroupement UI.
     *   `establishment.reservation.cancel` → `Établissement › Séjour`
     */
    public function uiGroup(): string
    {
        return match (true) {
            str_starts_with($this->value, 'platform.group.') => 'Plateforme › Clients',
            str_starts_with($this->value, 'platform.subscription.') => 'Plateforme › Souscriptions',
            str_starts_with($this->value, 'platform.plan.') => 'Plateforme › Plans',
            str_starts_with($this->value, 'platform.team.') => 'Plateforme › Équipe éditeur',
            str_starts_with($this->value, 'platform.support.') => 'Plateforme › Support',
            str_starts_with($this->value, 'platform.audit_log.') => 'Plateforme › Audit',
            str_starts_with($this->value, 'platform.config.') => 'Plateforme › Configuration',
            str_starts_with($this->value, 'platform.role.') => 'Plateforme › Rôles',

            str_starts_with($this->value, 'group.establishment.') => 'Groupe › Établissements',
            str_starts_with($this->value, 'group.brand.') => 'Groupe › Marques',
            str_starts_with($this->value, 'group.contract.') => 'Groupe › Contrats B2B',
            str_starts_with($this->value, 'group.member.') => 'Groupe › Personnel groupe',
            str_starts_with($this->value, 'group.directory.') => 'Groupe › Annuaire client',
            str_starts_with($this->value, 'group.subscription.') => 'Groupe › Souscription',
            str_starts_with($this->value, 'group.dashboard.') => 'Groupe › Consolidation',
            str_starts_with($this->value, 'group.role.') => 'Groupe › Rôles',

            str_starts_with($this->value, 'establishment.room.') => 'Établissement › Chambres',
            str_starts_with($this->value, 'establishment.reservation.') => 'Établissement › Séjour',
            str_starts_with($this->value, 'establishment.guest.') => 'Établissement › Clients hébergés',
            str_starts_with($this->value, 'establishment.folio.') => 'Établissement › Folio',
            str_starts_with($this->value, 'establishment.invoice.') => 'Établissement › Facturation',
            str_starts_with($this->value, 'establishment.payment.') => 'Établissement › Encaissement',
            str_starts_with($this->value, 'establishment.pos.') => 'Établissement › Point de vente',
            str_starts_with($this->value, 'establishment.cashier.') => 'Établissement › Caisse',
            str_starts_with($this->value, 'establishment.housekeeping.') => 'Établissement › Étages',
            str_starts_with($this->value, 'establishment.maintenance.') => 'Établissement › Maintenance',
            str_starts_with($this->value, 'establishment.minibar.') => 'Établissement › Minibar',
            str_starts_with($this->value, 'establishment.room_service.') => 'Établissement › Room service',
            str_starts_with($this->value, 'establishment.spa.') => 'Établissement › Spa',
            str_starts_with($this->value, 'establishment.config.') => 'Établissement › Configuration',
            str_starts_with($this->value, 'establishment.tax.') => 'Établissement › Taxes',
            str_starts_with($this->value, 'establishment.policy.') => 'Établissement › Politiques',
            str_starts_with($this->value, 'establishment.rate.') => 'Établissement › Tarification',
            str_starts_with($this->value, 'establishment.document_template.') => 'Établissement › Modèles de documents',
            str_starts_with($this->value, 'establishment.document.') => 'Établissement › Documents',
            str_starts_with($this->value, 'establishment.media.') => 'Établissement › Médias',
            str_starts_with($this->value, 'establishment.inventory.') => 'Établissement › Stocks',
            str_starts_with($this->value, 'establishment.purchasing.') => 'Établissement › Achats',
            str_starts_with($this->value, 'establishment.accounting.') => 'Établissement › Comptabilité',
            str_starts_with($this->value, 'establishment.user.') => 'Établissement › Personnel',
            str_starts_with($this->value, 'establishment.terminal.') => 'Établissement › Terminaux',
            str_starts_with($this->value, 'establishment.role.') => 'Établissement › Rôles',
            str_starts_with($this->value, 'establishment.permission.') => 'Établissement › Permissions',
            str_starts_with($this->value, 'establishment.audit_log.') => 'Établissement › Audit',

            default => $this->scope()->label(),
        };
    }

    /**
     * Étiquette humaine pour l'UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::PLATFORM_GROUP_READ => 'Consulter la fiche d\'un groupe client',
            self::PLATFORM_GROUP_LIST => 'Lister les groupes clients',
            self::PLATFORM_GROUP_UPDATE => 'Modifier un groupe client',
            self::PLATFORM_GROUP_SUSPEND => 'Suspendre un groupe client',
            self::PLATFORM_GROUP_REACTIVATE => 'Réactiver un groupe client',
            self::PLATFORM_GROUP_CREATE_VALIDATION => 'Valider la création d\'un établissement',

            self::PLATFORM_PLAN_CREATE => 'Créer un plan commercial',
            self::PLATFORM_PLAN_READ => 'Consulter un plan',
            self::PLATFORM_PLAN_UPDATE => 'Modifier un plan',
            self::PLATFORM_PLAN_DELETE => 'Supprimer un plan',
            self::PLATFORM_SUBSCRIPTION_READ => 'Consulter une souscription',
            self::PLATFORM_SUBSCRIPTION_SUSPEND => 'Suspendre une souscription (impayé)',
            self::PLATFORM_SUBSCRIPTION_REACTIVATE => 'Réactiver une souscription',
            self::PLATFORM_SUBSCRIPTION_INVOICE_READ => 'Consulter une facture SaaS',
            self::PLATFORM_SUBSCRIPTION_INVOICE_MANAGE => 'Générer, changer le statut ou corriger (avoir) une facture SaaS',
            self::PLATFORM_SUBSCRIPTION_EXPORT_LEDGER => 'Exporter le grand livre SaaS',

            self::PLATFORM_TEAM_INVITE => 'Inviter un membre de l\'équipe éditeur',
            self::PLATFORM_TEAM_LIST => 'Lister l\'équipe éditeur',
            self::PLATFORM_TEAM_UPDATE_ROLE => 'Modifier le rôle d\'un membre',
            self::PLATFORM_TEAM_REVOKE => 'Révoquer un membre',

            self::PLATFORM_SUPPORT_TICKET_READ => 'Consulter un ticket support',
            self::PLATFORM_SUPPORT_TICKET_REPLY => 'Répondre à un ticket support',
            self::PLATFORM_SUPPORT_TICKET_CHANGE_STATUS => 'Changer le statut d\'un ticket',
            self::PLATFORM_AUDIT_LOG_READ => 'Consulter le journal d\'audit plateforme',

            self::PLATFORM_CONFIG_READ => 'Consulter la configuration plateforme',
            self::PLATFORM_CONFIG_UPDATE => 'Modifier la configuration plateforme',

            self::PLATFORM_ROLE_CREATE => 'Créer un rôle plateforme',
            self::PLATFORM_ROLE_READ => 'Consulter les rôles plateforme',
            self::PLATFORM_ROLE_UPDATE => 'Modifier un rôle plateforme',
            self::PLATFORM_ROLE_DELETE => 'Supprimer un rôle plateforme',

            self::GROUP_ESTABLISHMENT_CREATE => 'Créer un établissement',
            self::GROUP_ESTABLISHMENT_READ => 'Consulter un établissement',
            self::GROUP_ESTABLISHMENT_LIST => 'Lister les établissements du groupe',
            self::GROUP_ESTABLISHMENT_UPDATE => 'Modifier un établissement',
            self::GROUP_ESTABLISHMENT_ARCHIVE => 'Archiver un établissement',
            self::GROUP_ESTABLISHMENT_RESTORE => 'Restaurer un établissement archivé',
            self::GROUP_ESTABLISHMENT_DESIGNATE_DIRECTOR => 'Désigner le directeur d\'un établissement',
            self::GROUP_ESTABLISHMENT_REVOKE_DIRECTOR => 'Révoquer le directeur d\'un établissement',

            self::GROUP_BRAND_CREATE => 'Créer une marque',
            self::GROUP_BRAND_READ => 'Consulter une marque',
            self::GROUP_BRAND_UPDATE => 'Modifier une marque',
            self::GROUP_BRAND_DELETE => 'Supprimer une marque',
            self::GROUP_BRAND_PUBLISH_MODEL => 'Publier un modèle groupe',

            self::GROUP_CONTRACT_CREATE => 'Créer un contrat-cadre B2B',
            self::GROUP_CONTRACT_READ => 'Consulter un contrat-cadre',
            self::GROUP_CONTRACT_UPDATE => 'Modifier un contrat-cadre',
            self::GROUP_CONTRACT_DELETE => 'Supprimer un contrat-cadre',

            self::GROUP_MEMBER_INVITE => 'Inviter un membre du groupe',
            self::GROUP_MEMBER_LIST => 'Lister les membres du groupe',
            self::GROUP_MEMBER_UPDATE_ROLE => 'Modifier le rôle d\'un membre',
            self::GROUP_MEMBER_REVOKE => 'Révoquer un membre du groupe',

            self::GROUP_DIRECTORY_PROPOSE_MATCH => 'Proposer un appariement client',
            self::GROUP_DIRECTORY_VALIDATE_MATCH => 'Valider un appariement',
            self::GROUP_DIRECTORY_READ => 'Consulter l\'annuaire',

            self::GROUP_SUBSCRIPTION_READ => 'Consulter la souscription',
            self::GROUP_SUBSCRIPTION_CHANGE_PLAN => 'Changer de plan',
            self::GROUP_SUBSCRIPTION_CANCEL => 'Résilier la souscription',

            self::GROUP_DASHBOARD_VIEW => 'Consulter le tableau de bord groupe',
            self::GROUP_DASHBOARD_EXPORT => 'Exporter les données groupe',

            self::GROUP_ROLE_CREATE => 'Créer un rôle groupe',
            self::GROUP_ROLE_READ => 'Consulter les rôles groupe',
            self::GROUP_ROLE_UPDATE => 'Modifier un rôle groupe',
            self::GROUP_ROLE_DELETE => 'Supprimer un rôle groupe',

            self::ESTABLISHMENT_ROOM_READ => 'Consulter une chambre',
            self::ESTABLISHMENT_ROOM_LIST => 'Lister les chambres',
            self::ESTABLISHMENT_ROOM_UPDATE => 'Modifier une chambre',
            self::ESTABLISHMENT_ROOM_CHANGE_STATUS => 'Changer le statut d\'une chambre',
            self::ESTABLISHMENT_ROOM_ASSIGN => 'Affecter une chambre à une réservation',
            self::ESTABLISHMENT_ROOM_BLOCK => 'Bloquer une chambre',

            self::ESTABLISHMENT_RESERVATION_READ => 'Consulter une réservation',
            self::ESTABLISHMENT_RESERVATION_LIST => 'Lister les réservations',
            self::ESTABLISHMENT_RESERVATION_CREATE => 'Créer une réservation',
            self::ESTABLISHMENT_RESERVATION_UPDATE => 'Modifier une réservation',
            self::ESTABLISHMENT_RESERVATION_CONFIRM => 'Confirmer une réservation',
            self::ESTABLISHMENT_RESERVATION_CANCEL => 'Annuler une réservation',
            self::ESTABLISHMENT_RESERVATION_NO_SHOW => 'Marquer un no-show',
            self::ESTABLISHMENT_RESERVATION_EXTEND => 'Prolonger un séjour',
            self::ESTABLISHMENT_RESERVATION_TRANSFER => 'Transférer une réservation',
            self::ESTABLISHMENT_RESERVATION_TAKE_GUARANTEE => 'Prendre une garantie',
            self::ESTABLISHMENT_RESERVATION_CHECK_IN => 'Effectuer un check-in',
            self::ESTABLISHMENT_RESERVATION_CHECK_OUT => 'Effectuer un check-out',
            self::ESTABLISHMENT_RESERVATION_APPLY_OVERRIDE => 'Déroger à une politique',

            self::ESTABLISHMENT_GUEST_READ => 'Consulter une fiche client',
            self::ESTABLISHMENT_GUEST_LIST => 'Lister les clients',
            self::ESTABLISHMENT_GUEST_CREATE => 'Créer une fiche client',
            self::ESTABLISHMENT_GUEST_UPDATE => 'Modifier une fiche client',
            self::ESTABLISHMENT_GUEST_BLACKLIST => 'Positionner la liste noire',
            self::ESTABLISHMENT_GUEST_LIFT_BLACKLIST => 'Lever la liste noire',
            self::ESTABLISHMENT_GUEST_MERGE => 'Fusionner deux fiches',
            self::ESTABLISHMENT_GUEST_UNMERGE => 'Annuler une fusion',
            self::ESTABLISHMENT_GUEST_EXPORT_PII => 'Exporter des données personnelles',

            self::ESTABLISHMENT_FOLIO_READ => 'Consulter un folio',
            self::ESTABLISHMENT_FOLIO_IMPUTE => 'Imputer une consommation',
            self::ESTABLISHMENT_FOLIO_CLOSE => 'Clôturer un folio',
            self::ESTABLISHMENT_FOLIO_SPLIT => 'Ventiler un folio',

            self::ESTABLISHMENT_INVOICE_READ => 'Consulter une facture',
            self::ESTABLISHMENT_INVOICE_ISSUE => 'Émettre une facture',
            self::ESTABLISHMENT_INVOICE_DOWNLOAD_PDF => 'Télécharger le PDF d\'une facture',
            self::ESTABLISHMENT_INVOICE_CREDIT_NOTE => 'Émettre un avoir',

            self::ESTABLISHMENT_PAYMENT_RECORD => 'Enregistrer un paiement',
            self::ESTABLISHMENT_PAYMENT_REFUND => 'Rembourser un paiement',
            self::ESTABLISHMENT_PAYMENT_RECEIVABLE_LIST => 'Lister les créances',
            self::ESTABLISHMENT_PAYMENT_RECEIVABLE_REMIND => 'Envoyer une relance',
            self::ESTABLISHMENT_PAYMENT_RECEIVABLE_WRITE_OFF => 'Passer en perte une créance',

            self::ESTABLISHMENT_POS_OPEN_SALE => 'Ouvrir une vente',
            self::ESTABLISHMENT_POS_ADD_LINE => 'Ajouter une ligne',
            self::ESTABLISHMENT_POS_VOID_LINE => 'Annuler une ligne',
            self::ESTABLISHMENT_POS_SETTLE => 'Encaisser une vente',
            self::ESTABLISHMENT_POS_TRANSFER_TO_FOLIO => 'Reporter une vente sur le folio',
            self::ESTABLISHMENT_POS_CANCEL_SALE => 'Annuler une vente',
            self::ESTABLISHMENT_POS_APPLY_ADJUSTMENT => 'Appliquer un ajustement (remise)',

            self::ESTABLISHMENT_CASHIER_OPEN_SESSION => 'Ouvrir une session de caisse',
            self::ESTABLISHMENT_CASHIER_CLOSE_SESSION => 'Clôturer une session de caisse',
            self::ESTABLISHMENT_CASHIER_DECLARE_GAP => 'Déclarer un écart de caisse',
            self::ESTABLISHMENT_CASHIER_Z_REPORT => 'Éditer un rapport Z',

            self::ESTABLISHMENT_HOUSEKEEPING_READ => 'Consulter les tâches d\'étage',
            self::ESTABLISHMENT_HOUSEKEEPING_PLAN => 'Planifier les tâches d\'étage',
            self::ESTABLISHMENT_HOUSEKEEPING_ASSIGN => 'Assigner une tâche',
            self::ESTABLISHMENT_HOUSEKEEPING_INSPECT => 'Inspecter une chambre',
            self::ESTABLISHMENT_HOUSEKEEPING_REJECT => 'Rejeter une chambre',

            self::ESTABLISHMENT_MAINTENANCE_READ => 'Consulter les tickets de maintenance',
            self::ESTABLISHMENT_MAINTENANCE_CREATE => 'Créer un ticket',
            self::ESTABLISHMENT_MAINTENANCE_RESOLVE => 'Résoudre un ticket',
            self::ESTABLISHMENT_MAINTENANCE_CLOSE => 'Clôturer un ticket',

            self::ESTABLISHMENT_MINIBAR_DECLARE => 'Déclarer une consommation minibar',
            self::ESTABLISHMENT_ROOM_SERVICE_CREATE => 'Créer une commande room service',
            self::ESTABLISHMENT_SPA_BOOK => 'Réserver une prestation spa',

            self::ESTABLISHMENT_CONFIG_READ => 'Consulter la configuration métier',
            self::ESTABLISHMENT_CONFIG_UPDATE => 'Modifier la configuration métier',
            self::ESTABLISHMENT_TAX_UPDATE => 'Modifier une taxe',
            self::ESTABLISHMENT_POLICY_UPDATE => 'Modifier une politique',
            self::ESTABLISHMENT_RATE_UPDATE => 'Modifier une grille tarifaire',
            self::ESTABLISHMENT_DOCUMENT_TEMPLATE_UPDATE => 'Modifier un modèle de document',

            self::ESTABLISHMENT_DOCUMENT_READ => 'Consulter un document',
            self::ESTABLISHMENT_DOCUMENT_LIST => 'Lister les documents',
            self::ESTABLISHMENT_DOCUMENT_CREATE => 'Déposer un document',
            self::ESTABLISHMENT_DOCUMENT_ARCHIVE => 'Archiver un document',
            self::ESTABLISHMENT_DOCUMENT_DOWNLOAD => 'Télécharger un document',
            self::ESTABLISHMENT_DOCUMENT_VIEW_SENSITIVE => 'Consulter un document sensible (PII)',
            self::ESTABLISHMENT_DOCUMENT_ANONYMISE => 'Anonymiser un document (RGPD)',

            self::ESTABLISHMENT_MEDIA_READ => 'Consulter les médias (photos, plans)',
            self::ESTABLISHMENT_MEDIA_WRITE => 'Déposer / modifier un média',
            self::ESTABLISHMENT_MEDIA_DELETE => 'Supprimer / anonymiser un média',

            self::ESTABLISHMENT_INVENTORY_READ => 'Consulter le stock',
            self::ESTABLISHMENT_INVENTORY_MOVE => 'Enregistrer un mouvement de stock',
            self::ESTABLISHMENT_INVENTORY_TRANSFER => 'Transférer du stock entre magasins',
            self::ESTABLISHMENT_INVENTORY_COUNT => 'Faire un inventaire',
            self::ESTABLISHMENT_MEDIA_READ => 'Consulter les médias (photos d\'articles)',
            self::ESTABLISHMENT_MEDIA_WRITE => 'Déposer un média',
            self::ESTABLISHMENT_MEDIA_DELETE => 'Supprimer / anonymiser un média',

            self::ESTABLISHMENT_PURCHASING_REQUEST => 'Demande d\'achat',
            self::ESTABLISHMENT_PURCHASING_APPROVE => 'Approuver une commande',
            self::ESTABLISHMENT_PURCHASING_RECEIVE => 'Réceptionner une marchandise',
            self::ESTABLISHMENT_PURCHASING_THREE_WAY_MATCH => 'Contrôle des trois voies',
            self::ESTABLISHMENT_PURCHASING_PAY => 'Régler un fournisseur',

            self::ESTABLISHMENT_PARTNER_LIST => 'Lister les partenaires',
            self::ESTABLISHMENT_PARTNER_READ => 'Consulter un partenaire',
            self::ESTABLISHMENT_PARTNER_CREATE => 'Créer un partenaire',
            self::ESTABLISHMENT_PARTNER_UPDATE => 'Modifier un partenaire',
            self::ESTABLISHMENT_PARTNER_CONTRACT_LIST => 'Lister les contrats partenaire',
            self::ESTABLISHMENT_PARTNER_CONTRACT_CREATE => 'Créer un contrat partenaire',
            self::ESTABLISHMENT_PARTNER_CONTRACT_UPDATE => 'Modifier un contrat partenaire',

            self::ESTABLISHMENT_ACCOUNTING_READ => 'Consulter la comptabilité',
            self::ESTABLISHMENT_ACCOUNTING_POST => 'Comptabiliser une écriture',
            self::ESTABLISHMENT_ACCOUNTING_EXPORT_FEC => 'Exporter le FEC',

            self::ESTABLISHMENT_USER_LIST => 'Lister les utilisateurs',
            self::ESTABLISHMENT_USER_INVITE => 'Inviter un utilisateur',
            self::ESTABLISHMENT_USER_UPDATE => 'Modifier un utilisateur',
            self::ESTABLISHMENT_USER_REVOKE => 'Révoquer un utilisateur',
            self::ESTABLISHMENT_TERMINAL_ENROLL => 'Enrôler un terminal',
            self::ESTABLISHMENT_TERMINAL_REVOKE => 'Révoquer un terminal',

            self::ESTABLISHMENT_ROLE_CREATE => 'Créer un rôle établissement',
            self::ESTABLISHMENT_ROLE_READ => 'Consulter les rôles établissement',
            self::ESTABLISHMENT_ROLE_UPDATE => 'Modifier un rôle établissement',
            self::ESTABLISHMENT_ROLE_DELETE => 'Supprimer un rôle établissement',

            self::ESTABLISHMENT_PERMISSION_OVERRIDE => 'Retirer une permission à un utilisateur',

            self::ESTABLISHMENT_DASHBOARD_VIEW => 'Consulter le tableau de bord exploitation',
            self::ESTABLISHMENT_AUDIT_LOG_READ => 'Consulter le journal d\'audit établissement',
        };
    }

    /**
     * La permission est sensible (audit renforcé, MFA possible).
     * Source : permissions §5 (A7).
     */
    public function isSensitive(): bool
    {
        return match ($this) {
            self::PLATFORM_GROUP_SUSPEND,
            self::PLATFORM_GROUP_REACTIVATE,
            self::PLATFORM_SUBSCRIPTION_SUSPEND,
            self::PLATFORM_SUBSCRIPTION_REACTIVATE,
            self::PLATFORM_TEAM_UPDATE_ROLE,
            self::PLATFORM_TEAM_REVOKE,
            self::PLATFORM_ROLE_UPDATE,
            self::PLATFORM_ROLE_DELETE,

            self::GROUP_ESTABLISHMENT_CREATE,
            self::GROUP_ESTABLISHMENT_DESIGNATE_DIRECTOR,
            self::GROUP_ESTABLISHMENT_REVOKE_DIRECTOR,
            self::GROUP_MEMBER_REVOKE,
            self::GROUP_DIRECTORY_VALIDATE_MATCH,
            self::GROUP_SUBSCRIPTION_CHANGE_PLAN,
            self::GROUP_SUBSCRIPTION_CANCEL,

            self::ESTABLISHMENT_RESERVATION_CANCEL,
            self::ESTABLISHMENT_RESERVATION_TRANSFER,
            self::ESTABLISHMENT_RESERVATION_TAKE_GUARANTEE,
            self::ESTABLISHMENT_RESERVATION_APPLY_OVERRIDE,
            self::ESTABLISHMENT_GUEST_BLACKLIST,
            self::ESTABLISHMENT_GUEST_LIFT_BLACKLIST,
            self::ESTABLISHMENT_GUEST_MERGE,
            self::ESTABLISHMENT_GUEST_UNMERGE,
            self::ESTABLISHMENT_GUEST_EXPORT_PII,
            self::ESTABLISHMENT_INVOICE_ISSUE,
            self::ESTABLISHMENT_INVOICE_CREDIT_NOTE,
            self::ESTABLISHMENT_PAYMENT_REFUND,
            self::ESTABLISHMENT_PAYMENT_RECEIVABLE_WRITE_OFF,
            self::ESTABLISHMENT_POS_VOID_LINE,
            self::ESTABLISHMENT_POS_CANCEL_SALE,
            self::ESTABLISHMENT_POS_APPLY_ADJUSTMENT,
            self::ESTABLISHMENT_CASHIER_DECLARE_GAP,
            self::ESTABLISHMENT_HOUSEKEEPING_REJECT,
            self::ESTABLISHMENT_TAX_UPDATE,
            self::ESTABLISHMENT_POLICY_UPDATE,
            self::ESTABLISHMENT_RATE_UPDATE,
            self::ESTABLISHMENT_PARTNER_CONTRACT_CREATE,
            self::ESTABLISHMENT_PARTNER_CONTRACT_UPDATE,
            self::ESTABLISHMENT_USER_REVOKE,
            self::ESTABLISHMENT_TERMINAL_REVOKE,
            self::ESTABLISHMENT_ROLE_DELETE,
            self::ESTABLISHMENT_PERMISSION_OVERRIDE,
            self::ESTABLISHMENT_PURCHASING_APPROVE,
            self::ESTABLISHMENT_PURCHASING_PAY,
            self::ESTABLISHMENT_DOCUMENT_VIEW_SENSITIVE,
            self::ESTABLISHMENT_DOCUMENT_ANONYMISE => true,
            self::ESTABLISHMENT_MEDIA_DELETE => true,
            default => false,
        };
    }

    /**
     * Catalogue complet des permissions sous forme de liste stable.
     * Utilisé par le seeder, l'UI matrice et les tests.
     *
     * @return list<self>
     */
    public static function catalog(): array
    {
        return self::cases();
    }

    /**
     * Description métier courte (utilisée par le seeder et l'UI).
     * Pour les permissions très spécifiques, on retourne la même
     * chaîne que `label()` — c'est volontaire, label est déjà
     * formulé en français métier.
     */
    public function description(): string
    {
        return $this->label();
    }
}
