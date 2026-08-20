/**
 * Libellés de statuts — registre unique.
 *
 * Source de vérité unique pour la traduction des enums backend en
 * langage métier. Chaque valeur provient d'un enum PHP côté API
 * (répertoire `app/Domain/<Module>/Enums/`). Tout nouveau statut
 * ajouté à un enum backend DOIT apparaître ici et nulle part
 * ailleurs — sinon l'utilisateur verra une valeur technique brute.
 *
 * Convention : on respecte la casse du wire-format
 * (snake_case ou SCREAMING_SNAKE selon l'enum). En cas de divergence
 * entre un enum PHP et son miroir TypeScript, c'est l'enum PHP qui
 * fait foi (cf. `FolioStatus` : `SUSPENDED` côté TS → `CANCELLED`
 * côté PHP — corrigé ici).
 *
 * La règle « l'interface ne parle que le métier » ne se négocie pas
 * ([D-039](../docs/00-vision/journal-decisions.md)).
 */

import type { RoomStatus } from "@hotel-erp/domain-types";

// ─── Chambres ─────────────────────────────────────────────────────────
// Wire : snake_case. Source : `Room\Models\RoomStatus` (M2-18).
export const ROOM_STATUS_LABELS: Record<RoomStatus, string> = {
  vacant_clean: "Vacant / propre",
  vacant_dirty: "Vacant / sale",
  cleaning_in_progress: "Ménage en cours",
  occupied_clean: "Occupé / propre",
  occupied_dirty: "Occupé / sale",
  inspected: "Vacant / inspecté",
  out_of_service: "Hors service",
  out_of_order: "Hors d'usage",
  blocked: "Bloquée",
};

/** Libellé court pour les espaces contraints (rack, légende). */
export const ROOM_STATUS_SHORT: Record<RoomStatus, string> = {
  vacant_clean: "Libre",
  vacant_dirty: "À nettoyer",
  cleaning_in_progress: "Ménage",
  occupied_clean: "Occupée",
  occupied_dirty: "À recoucher",
  inspected: "Inspectée",
  out_of_service: "Hors service",
  out_of_order: "Hors d'usage",
  blocked: "Bloquée",
};

// ─── Réservations ─────────────────────────────────────────────────────
// Wire : snake_case. Source : `Reservation\Enums\ReservationStatus` (M11).
export const RESERVATION_STATUS_LABELS = {
  draft: "Brouillon",
  pending: "En attente de confirmation",
  confirmed: "Confirmée",
  guaranteed: "Garantie",
  checked_in: "Arrivée",
  checked_out: "Départ",
  cancelled: "Annulée",
  no_show: "No-show",
} as const;

export type ReservationStatus = keyof typeof RESERVATION_STATUS_LABELS;

// ─── Factures ─────────────────────────────────────────────────────────
// Wire : snake_case. Source : `Billing\Enums\InvoiceStatus` (M15).
export const INVOICE_STATUS_LABELS = {
  draft: "Brouillon",
  pending: "En attente",
  paid: "Réglée",
  overdue: "Impayée",
  void: "Annulée",
  partially_paid: "Partiellement réglée",
  refunded: "Remboursée",
} as const;

export type InvoiceStatus = keyof typeof INVOICE_STATUS_LABELS;

// ─── Paiements ────────────────────────────────────────────────────────
export const PAYMENT_STATUS_LABELS = {
  pending: "En attente",
  authorized: "Autorisé",
  captured: "Encaissé",
  failed: "Refusé",
  refunded: "Remboursé",
  cancelled: "Annulé",
} as const;

export type PaymentStatus = keyof typeof PAYMENT_STATUS_LABELS;

// ─── Canaux de réservation ───────────────────────────────────────────
export const RESERVATION_CHANNEL_LABELS = {
  direct: "Direct",
  phone: "Téléphone",
  email: "Courriel",
  booking_engine: "Site de l'hôtel",
  channel_manager: "Channel Manager",
  ota: "OTA",
  walk_in: "Walk-in",
  corporate: "Entreprise",
  travel_agent: "Agence",
} as const;

// ─── Établissements ───────────────────────────────────────────────────
// Wire : snake_case. Source : `Establishment\Models\EstablishmentStatus` (M1).
export const ESTABLISHMENT_STATUS_LABELS = {
  draft: "Brouillon",
  active: "En exploitation",
  paused: "En pause",
  archived: "Archivé",
} as const;

export type EstablishmentStatus = keyof typeof ESTABLISHMENT_STATUS_LABELS;

// ─── Établissements côté plateforme (tenant) ─────────────────────────
export const TENANT_STATUS_LABELS = {
  ...ESTABLISHMENT_STATUS_LABELS,
  pending_validation: "En attente de validation",
  rejected: "Refusé",
} as const;

// ─── Catégories de chambre ───────────────────────────────────────────
export const CATEGORY_STATUS_LABELS = {
  active: "En vente",
  inactive: "Retirée de la vente",
  draft: "Brouillon",
} as const;

export type CategoryStatus = keyof typeof CATEGORY_STATUS_LABELS;

// ─── Intégrations ────────────────────────────────────────────────────
// Wire : snake_case. Source : `Integration\Models\IntegrationStatus` (M5).
export const INTEGRATION_STATUS_LABELS = {
  pending: "En cours de configuration",
  active: "Connecté",
  disabled: "Désactivé",
  failed: "Échec de connexion",
  error: "Erreur",
} as const;

export type IntegrationStatus = keyof typeof INTEGRATION_STATUS_LABELS;

// ─── Maintenance ─────────────────────────────────────────────────────
// Wire : snake_case. Source : `Maintenance\Enums\TicketStatus` (M16).
export const MAINTENANCE_STATUS_LABELS = {
  open: "À traiter",
  in_progress: "En cours",
  waiting_parts: "En attente de pièces",
  resolved: "Résolu",
  closed: "Clôturé",
} as const;

export type MaintenanceStatus = keyof typeof MAINTENANCE_STATUS_LABELS;

// ─── Ménage ───────────────────────────────────────────────────────────
export const HOUSEKEEPING_STATUS_LABELS = {
  pending: "À faire",
  in_progress: "En cours",
  done: "Terminée",
  skipped: "Reportée",
} as const;

export type HousekeepingStatus = keyof typeof HOUSEKEEPING_STATUS_LABELS;

// ─── Workflows ───────────────────────────────────────────────────────
export const WORKFLOW_STATUS_LABELS = {
  pending: "En attente",
  active: "En cours",
  completed: "Terminé",
  failed: "Échoué",
  cancelled: "Annulé",
} as const;

// ─── Abonnements ─────────────────────────────────────────────────────
export const SUBSCRIPTION_STATUS_LABELS = {
  active: "Actif",
  trialing: "En essai",
  past_due: "Impayé",
  suspended: "Suspendu",
  cancelled: "Résilié",
  paused: "En pause",
} as const;

export type SubscriptionStatus = keyof typeof SUBSCRIPTION_STATUS_LABELS;

// ─── POS / Lignes de ticket de caisse ────────────────────────────────
export const POS_LINE_STATUS_LABELS = {
  draft: "Brouillon",
  sent: "Envoyée en cuisine",
  preparing: "En préparation",
  ready: "Prête à servir",
  served: "Servie",
  voided: "Annulée",
} as const;

// ─── POS / Séances de caisse ─────────────────────────────────────────
export const CASH_SESSION_STATUS_LABELS = {
  open: "Ouverte",
  closed: "Clôturée",
  suspended: "Suspendue",
} as const;

// ─── Types de folio ──────────────────────────────────────────────────
// Wire : SCREAMING_SNAKE. Source : `folio.ts` (TS).
export const FOLIO_TYPE_LABELS = {
  GUEST: "Séjour client",
  CITY: "City ledger",
  PERSONAL: "Personnel",
  GROUP: "Groupe",
} as const;

// ─── Statut de folio ─────────────────────────────────────────────────
// Wire : SCREAMING_SNAKE. **Source de vérité = PHP enum `FolioStatus`**
// (`app/Domain/Folio/Enums/FolioStatus.php`). La valeur TS historique
// `SUSPENDED` n'existe pas côté backend — alignement appliqué.
export const FOLIO_STATUS_LABELS = {
  OPEN: "Ouvert",
  CLOSED: "Clôturé",
  CANCELLED: "Annulé",
} as const;

export type FolioStatus = keyof typeof FOLIO_STATUS_LABELS;

// ─── Moyens de paiement ──────────────────────────────────────────────
export const PAYMENT_METHOD_LABELS = {
  cash: "Espèces",
  card: "Carte",
  bank_transfer: "Virement",
  check: "Chèque",
  city_ledger: "City ledger",
  voucher: "Bon / avoir",
  online_gateway: "Paiement en ligne",
  mobile_money: "Mobile Money",
  other: "Autre",
} as const;

export type PaymentMethod = keyof typeof PAYMENT_METHOD_LABELS;

// ─── Terminaux ───────────────────────────────────────────────────────
export const TERMINAL_STATUS_LABELS = {
  active: "Actif",
  suspended: "Suspendu",
  retired: "Retiré",
} as const;

export type TerminalStatus = keyof typeof TERMINAL_STATUS_LABELS;

// ─── Tickets de support (M25) ────────────────────────────────────────
// Wire : snake_case. Source : `Support\Enums\SupportTicketStatus`.
// L'enum PHP définit `label()` mais le frontend applique ses propres
// libellés (cohérence avec le reste du registre).
export const SUPPORT_TICKET_STATUS_LABELS = {
  open: "Ouvert",
  in_progress: "En cours",
  waiting_customer: "En attente client",
  resolved: "Résolu",
  closed: "Fermé",
} as const;

export type SupportTicketStatus = keyof typeof SUPPORT_TICKET_STATUS_LABELS;

// ─── Transferts de stock (M34) ────────────────────────────────────────
// Wire : SCREAMING_SNAKE. Source : `Inventory\Enums\StockTransferStatus`.
export const STOCK_TRANSFER_STATUS_LABELS = {
  DRAFT: "Brouillon",
  IN_TRANSIT: "En transit",
  COMPLETED: "Réceptionné",
  CANCELLED: "Annulé",
} as const;

export type StockTransferStatus = keyof typeof STOCK_TRANSFER_STATUS_LABELS;

// ─── Inventaires (M34) ───────────────────────────────────────────────
// Wire : SCREAMING_SNAKE. Source : `Inventory\Enums\InventoryCountStatus`.
export const INVENTORY_COUNT_STATUS_LABELS = {
  DRAFT: "Brouillon",
  IN_PROGRESS: "En cours",
  AWAITING_VALIDATION: "En attente de validation",
  VALIDATED: "Validé",
  CANCELLED: "Annulé",
} as const;

export type InventoryCountStatus = keyof typeof INVENTORY_COUNT_STATUS_LABELS;

// ─── Bons de commande (M33) ──────────────────────────────────────────
// Wire : SCREAMING_SNAKE. Source : `Purchasing\Enums\PurchaseOrderStatus`.
export const PURCHASE_ORDER_STATUS_LABELS = {
  DRAFT: "Brouillon",
  PENDING_APPROVAL: "En attente d'approbation",
  APPROVED: "Approuvé",
  SENT: "Envoyé au fournisseur",
  PARTIALLY_RECEIVED: "Partiellement reçu",
  FULLY_RECEIVED: "Reçu intégralement",
  INVOICED: "Facturé",
  CLOSED: "Clôturé",
  CANCELLED: "Annulé",
} as const;

export type PurchaseOrderStatus = keyof typeof PURCHASE_ORDER_STATUS_LABELS;

// ─── Demandes d'achat (M33) ──────────────────────────────────────────
// Wire : SCREAMING_SNAKE. Source : `Purchasing\Enums\PurchaseRequestStatus`.
export const PURCHASE_REQUEST_STATUS_LABELS = {
  DRAFT: "Brouillon",
  PENDING_APPROVAL: "En attente d'approbation",
  APPROVED: "Approuvée",
  REJECTED: "Refusée",
  CONVERTED: "Convertie en commande",
  CANCELLED: "Annulée",
} as const;

export type PurchaseRequestStatus = keyof typeof PURCHASE_REQUEST_STATUS_LABELS;

// ─── Réceptions de marchandises (M33) ────────────────────────────────
// Wire : SCREAMING_SNAKE. Source : `Purchasing\Enums\GoodsReceiptStatus`.
export const GOODS_RECEIPT_STATUS_LABELS = {
  DRAFT: "Brouillon",
  RECEIVED: "Réceptionné",
  VALIDATED: "Validé",
  CANCELLED: "Annulé",
} as const;

export type GoodsReceiptStatus = keyof typeof GOODS_RECEIPT_STATUS_LABELS;

// ─── Factures fournisseurs (M33) ─────────────────────────────────────
// Wire : SCREAMING_SNAKE. Source : `Purchasing\Enums\SupplierInvoiceStatus`.
export const SUPPLIER_INVOICE_STATUS_LABELS = {
  PENDING_MATCH: "En attente de rapprochement",
  THREE_WAY_MATCHED: "Rapprochement à 3 voix",
  TWO_WAY_MATCHED: "Rapprochement à 2 voix",
  DISPUTED: "En litige",
  APPROVED: "Approuvée",
  PAID: "Payée",
  CANCELLED: "Annulée",
} as const;

export type SupplierInvoiceStatus = keyof typeof SUPPLIER_INVOICE_STATUS_LABELS;

// ─── Réclamations (M28) ───────────────────────────────────────────────
// Wire : SCREAMING_SNAKE. Source : `Complaint\Enums\ComplaintStatus`.
export const COMPLAINT_STATUS_LABELS = {
  OPEN: "Ouverte",
  INVESTIGATING: "En cours d'investigation",
  RESOLVED: "Résolue",
  CLOSED: "Fermée",
} as const;

export type ComplaintStatus = keyof typeof COMPLAINT_STATUS_LABELS;

// ─── Documents (M39) ──────────────────────────────────────────────────
// Wire : snake_case. Source : `Document\Enums\DocumentStatus`.
export const DOCUMENT_STATUS_LABELS = {
  active: "Actif",
  archived: "Archivé",
} as const;

export type DocumentStatus = keyof typeof DOCUMENT_STATUS_LABELS;

// ─── Plans tarifaires (M8) ────────────────────────────────────────────
// Wire : SCREAMING_SNAKE. Source : `Rate\Models\RatePlan` (is_active boolean)
// et `Rate\Models\RatePlanType`. Pas de statut enum côté PHP —
// l'UI dérive l'état du booléen `is_active` et de la plage de validité.
export const RATE_PLAN_STATUS_LABELS = {
  active: "En vigueur",
  inactive: "Hors vigueur",
  archived: "Archivé",
} as const;

export const RATE_PLAN_TYPE_LABELS = {
  PUBLIC: "Tarif public",
  BAR: "Meilleur tarif disponible",
  NEGOTIATED: "Tarif négocié",
  CORPORATE: "Entreprise",
  WEEKLY: "Séjour longue durée (semaine)",
  MONTHLY: "Séjour longue durée (mois)",
} as const;

// ─── Méthodes de paiement (réglages) ──────────────────────────────────
export const PAYMENT_METHOD_CONFIG_LABELS = {
  cash: "Espèces",
  card: "Carte",
  bank_transfer: "Virement",
  check: "Chèque",
  city_ledger: "City ledger",
  voucher: "Bon / avoir",
  online_gateway: "Paiement en ligne",
  mobile_money: "Mobile Money",
  other: "Autre",
} as const;

// ─── Audit / actions ─────────────────────────────────────────────────
// Source : `audit_logs.action` (snake_case + valeurs énumérées par module).
export const AUDIT_ACTION_LABELS: Record<string, string> = {
  created: "Création",
  updated: "Modification",
  deleted: "Suppression",
  opened: "Ouverture",
  closed: "Clôture",
  assigned: "Assignation",
  unassigned: "Désassignation",
  archived: "Archivage",
  restored: "Restauration",
  published: "Publication",
  scheduled: "Planification",
  started: "Démarrage",
  completed: "Achèvement",
  cancelled: "Annulation",
  approved: "Approbation",
  rejected: "Refus",
  sent: "Envoi",
  received: "Réception",
  confirmed: "Confirmation",
  reset: "Réinitialisation",
  printed: "Impression",
  exported: "Export",
  imported: "Import",
  attached: "Pièce jointe ajoutée",
  detached: "Pièce jointe retirée",
  anonymised: "Anonymisation",
  checked_in: "Check-in",
  checked_out: "Check-out",
  marked_dirty: "Marquée sale",
  marked_clean: "Marquée propre",
  inspected: "Inspection",
  blocked: "Blocage",
  unblocked: "Déblocage",
  activated: "Mise en service",
  paused: "Mise en pause",
};

// ─── Spa (M22) ────────────────────────────────────────────────────────
export const SPA_BOOKING_STATUS_LABELS = {
  scheduled: "Programmé",
  confirmed: "Confirmé",
  in_progress: "En cours",
  completed: "Terminé",
  cancelled: "Annulé",
  no_show: "No-show",
} as const;

export type SpaBookingStatus = keyof typeof SPA_BOOKING_STATUS_LABELS;

// ─── Salles de conférence (M22) ──────────────────────────────────────
export const CONFERENCE_BOOKING_STATUS_LABELS = {
  provisional: "Provisoire",
  confirmed: "Confirmée",
  in_progress: "En cours",
  completed: "Terminée",
  cancelled: "Annulée",
} as const;

export type ConferenceBookingStatus = keyof typeof CONFERENCE_BOOKING_STATUS_LABELS;

// ─── Événements (M22) ────────────────────────────────────────────────
export const EVENT_STATUS_LABELS = {
  draft: "Brouillon",
  confirmed: "Confirmé",
  in_progress: "En cours",
  completed: "Terminé",
  cancelled: "Annulé",
} as const;

export type EventStatus = keyof typeof EVENT_STATUS_LABELS;

/** Type d'événement (M22) — wire SCREAMING_SNAKE. */
export const EVENT_KIND_LABELS = {
  WEDDING: "Mariage",
  SEMINAR: "Séminaire",
  BANQUET: "Banquet",
  RECEPTION: "Réception",
  CONFERENCE: "Conférence",
} as const;

export type EventKind = keyof typeof EVENT_KIND_LABELS;

// ─── Rôles ────────────────────────────────────────────────────────────
// Wire : snake_case. Source : `Identity\Enums\EstablishmentRole` (M4).
// Le backend PHP porte ses propres labels ; le frontend les ré-utilise
// pour la cohérence d'affichage (les slugs ne sont jamais exposés).
export const ESTABLISHMENT_ROLE_LABELS: Record<string, string> = {
  director: "Direction",
  administrator: "Administrateur",
  head_receptionist: "Réception en chef",
  receptionist: "Réceptionniste",
  night_auditor: "Auditeur de nuit",
  housekeeper_lead: "Gouvernante en chef",
  housekeeper: "Femme / valet de chambre",
  maintenance_lead: "Responsable maintenance",
  maintenance_agent: "Agent de maintenance",
  pos_lead: "Responsable point de vente",
  server: "Serveur",
  accounting_lead: "Responsable comptabilité",
  accountant: "Comptable",
  revenue_manager: "Revenue manager",
  purchasing_lead: "Responsable achats",
  purchasing_agent: "Acheteur",
  hr_manager: "Responsable RH",
  marketing_manager: "Responsable marketing",
  reporting_analyst: "Analyste reporting",
  auditor: "Auditeur",
  reader: "Lecteur",
};

// Source : `Identity\Enums\VendorRole` (équipe plateforme).
export const VENDOR_ROLE_LABELS: Record<string, string> = {
  super_admin: "Super administrateur",
  commercial_editor: "Commercial éditeur",
  support_platform: "Support plateforme",
  finance_editor: "Finance éditeur",
  engineering_platform: "Ingénierie plateforme",
};

// Source : `Identity\Enums\GroupRole` (siège client).
export const GROUP_ROLE_LABELS: Record<string, string> = {
  group_admin: "Responsable de groupe",
  group_controller: "Contrôleur de gestion groupe",
  group_revenue_manager: "Revenue manager groupe",
  group_hr_manager: "Responsable RH groupe",
  group_auditor: "Lecteur consolidé",
};

// ─── Taxes (M6) ───────────────────────────────────────────────────────
export const TAX_TYPE_LABELS = {
  vat: "TVA",
  tourist_tax: "Taxe de séjour",
  service_charge: "Frais de service",
  local: "Taxe locale",
} as const;

export const TAX_STATUS_LABELS = {
  draft: "Brouillon",
  active: "En vigueur",
  inactive: "Désactivée",
} as const;

// ─── Devises (M6) ─────────────────────────────────────────────────────
export const CURRENCY_STATUS_LABELS = {
  active: "Active",
  inactive: "Désactivée",
  draft: "Brouillon",
} as const;

// ─── Modèles de documents / e-mail (M5) ───────────────────────────────
export const TEMPLATE_STATUS_LABELS = {
  active: "Actif",
  inactive: "Désactivé",
  draft: "Brouillon",
} as const;

// ─── Modèles WhatsApp (M5) ────────────────────────────────────────────
export const WHATSAPP_TEMPLATE_STATUS_LABELS = {
  draft: "Brouillon",
  pending: "En attente de validation",
  approved: "Validé",
  rejected: "Refusé",
  paused: "En pause",
} as const;

// ─── Commandes de services (M15) ──────────────────────────────────────
export const SERVICE_ORDER_STATUS_LABELS = {
  draft: "Brouillon",
  submitted: "Transmise",
  accepted: "Acceptée",
  in_progress: "En cours",
  ready: "Prête",
  delivered: "Livrée",
  cancelled: "Annulée",
} as const;

// ─── Règles de yield (M8) ─────────────────────────────────────────────
export const YIELD_CONDITION_KIND_LABELS = {
  OCCUPANCY_ABOVE: "Taux d'occupation supérieur à",
  OCCUPANCY_BELOW: "Taux d'occupation inférieur à",
  DAYS_BEFORE_ARRIVAL_BELOW: "Arrivée dans moins de",
  DAYS_BEFORE_ARRIVAL_ABOVE: "Arrivée dans plus de",
  LOS_ABOVE: "Durée de séjour supérieure à",
} as const;

export const YIELD_ADJUSTMENT_KIND_LABELS = {
  PERCENT_INCREASE: "+",
  PERCENT_DECREASE: "−",
  AMOUNT_INCREASE: "+",
  AMOUNT_DECREASE: "−",
} as const;

// ─── Helper ──────────────────────────────────────────────────────────
/** Libellé générique d'un statut à partir d'un registre. */
export function statusLabel<T extends string>(
  registry: Record<T, string>,
  value: string | null | undefined,
  fallback?: string,
): string {
  if (!value) return fallback ?? "—";
  return (registry as Record<string, string>)[value] ?? fallback ?? value;
}