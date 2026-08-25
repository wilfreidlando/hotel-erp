/**
 * Status registry — single source of truth for every business status
 * displayed in the UI.
 *
 * Why this file exists
 * --------------------
 * Before this refactor, each page re-declared its own `STATUS_LABEL`,
 * `STATUS_VARIANT`, `STATUS_ICON` records. Two pages with the same
 * enum ended up with different translations, different colours, or
 * different phrasings. Designers chasing consistency had to grep every
 * file.
 *
 * Adding a new enum status:
 *   1. Extend the enum in `domain-types`.
 *   2. Add the label / variant / icon here.
 *   3. That's it — every consumer picks the new value up automatically.
 *
 * The registry is i18n-aware: labels can be either a plain string
 * (when the same in both languages, e.g. "VIP") or a function that
 * receives a `t()` translator. The wrapper `pickLabel` resolves it.
 */

import type { Variant } from "@/presentation/primitives";
import type {
  FolioStatus,
  GuaranteeType,
  GuestType,
  HousekeepingTaskPriority,
  HousekeepingTaskStatus,
  InvoiceStatus,
  MaintenancePriority,
  MaintenanceTicketStatus,
  PaymentMode,
  PaymentStatus,
  PosSaleChannel,
  PosSaleStatus,
  ReservationSource,
  ReservationStatus,
  RoomStatus,
  SaasSubscriptionStatus,
  StockItemKind,
  StockMovementType,
  StockTransferStatus,
  InventoryCountStatus,
  WarehouseKind,
  Unit,
  ValuationMethod,
} from "@hotel-erp/domain-types";

/** Generic helper: pick a label that may be a string or a `t()` callback. */
export function pickLabel(
  entry: string | ((t: (key: string) => string) => string),
  t: (key: string) => string,
): string {
  return typeof entry === "function" ? entry(t) : entry;
}

// ============================================================================
// Reservation statuses (Module 9)
// ============================================================================

export const RESERVATION_STATUS_LABEL: Record<ReservationStatus, string> = {
  DRAFT: "Brouillon",
  PENDING: "En attente",
  CONFIRMED: "Confirmée",
  GUARANTEED: "Garantie",
  CHECKED_IN: "Arrivée",
  CHECKED_OUT: "Départ",
  CANCELLED: "Annulée",
  NO_SHOW: "No-show",
  // Chantier 22 (M9-É14) — 9e statut backend (M1-14, D-057) : émis
  // quand l'établissement est mis en pause. La réservation attend un
  // arbitrage (reclassement, confirmation en exception ou
  // annulation) par un opérateur — jamais de jargon technique
  // (« pause établissement » resterait un terme d'exploitation, pas
  // un terme développeur).
  PENDING_REALLOCATION: "En attente de reclassement",
};

export const RESERVATION_STATUS_VARIANT: Record<ReservationStatus, Variant> = {
  DRAFT: "muted",
  PENDING: "warning",
  CONFIRMED: "info",
  GUARANTEED: "success",
  CHECKED_IN: "success",
  CHECKED_OUT: "neutral",
  CANCELLED: "danger",
  NO_SHOW: "danger",
  PENDING_REALLOCATION: "warning",
};

export const RESERVATION_STATUS_HELPER_TEXT: Record<ReservationStatus, string> = {
  DRAFT: "La réservation n'est pas encore finalisée.",
  PENDING: "En attente de confirmation ou de garantie.",
  CONFIRMED: "Réservation confirmée par le client.",
  GUARANTEED: "Garantie prise (carte, acompte, agence).",
  CHECKED_IN: "Le client est arrivé et a pris possession de sa chambre.",
  CHECKED_OUT: "Le client a libéré la chambre et soldé son folio.",
  CANCELLED: "Réservation annulée.",
  NO_SHOW: "Le client ne s'est pas présenté.",
  PENDING_REALLOCATION:
    "L'établissement est temporairement en pause : cette réservation attend une décision (reclassement, confirmation ou annulation).",
};

// ============================================================================
// Room statuses (Module 2)
// ============================================================================

export const ROOM_STATUS_LABEL: Record<RoomStatus, string> = {
  // Chantier 17 — M2-É3 : `cleaning_in_progress` ajouté. Le libellé
  // reste en français métier (« Ménage en cours ») — cohérent avec
  // la convention de la page (pas de terme technique).
  vacant_clean: "Libre / Propre",
  vacant_dirty: "Libre / Sale",
  cleaning_in_progress: "Ménage en cours",
  occupied_clean: "Occupée / Propre",
  occupied_dirty: "Occupée / Sale",
  inspected: "Vacant / Inspecté",
  blocked: "Bloquée",
  out_of_service: "Hors service",
  out_of_order: "Hors d'usage",
};

export const ROOM_STATUS_VARIANT: Record<RoomStatus, Variant> = {
  vacant_clean: "success",
  vacant_dirty: "warning",
  cleaning_in_progress: "info",
  occupied_clean: "info",
  occupied_dirty: "warning",
  inspected: "success",
  blocked: "danger",
  out_of_service: "muted",
  out_of_order: "danger",
};

export const ROOM_STATUS_SHORT: Record<RoomStatus, string> = {
  vacant_clean: "Libre",
  vacant_dirty: "À nettoyer",
  cleaning_in_progress: "Ménage",
  occupied_clean: "Occupée",
  occupied_dirty: "À relaver",
  inspected: "Inspectée",
  blocked: "Bloquée",
  out_of_service: "HS",
  out_of_order: "Hd'usage",
};

// ============================================================================
// Folio statuses (Module 30)
// ============================================================================

export const FOLIO_STATUS_LABEL: Record<FolioStatus, string> = {
  OPEN: "Ouvert",
  CLOSED: "Clôturé",
  CANCELLED: "Annulé",
};

export const FOLIO_STATUS_VARIANT: Record<FolioStatus, Variant> = {
  OPEN: "info",
  CLOSED: "success",
  CANCELLED: "muted",
};

/**
 * Origine d'une charge de folio / ligne de facture — chantier 21.
 * Pas un enum `domain-types` unique : côté serveur, une ligne de
 * facture de séjour reprend `FolioChargeSource`
 * (`ROOM_CHARGE`, `POS`, `SPA`, `MINIBAR`, `ROOM_SERVICE`, `PARKING`,
 * `LAUNDRY`, `MANUAL`, `TAX`, `OTHER`), tandis qu'une ligne saisie
 * manuellement peut porter toute chaîne fournie par l'appelant — voir
 * le commentaire de `InvoiceLine.source` dans
 * `packages/domain-types/src/billing.ts`. `Record<string, string>`
 * volontairement, avec un repli en français à l'appel plutôt qu'une
 * valeur brute non traduite.
 */
export const FOLIO_CHARGE_SOURCE_LABEL: Record<string, string> = {
  ROOM_CHARGE: "Hébergement",
  RESERVATION: "Hébergement",
  POS: "Restauration & Bar",
  ROOM_SERVICE: "Room service",
  MINIBAR: "Minibar",
  SPA: "Spa & bien-être",
  LAUNDRY: "Blanchisserie",
  PARKING: "Parking",
  MAINTENANCE: "Maintenance",
  TAX: "Taxe",
  MANUAL: "Frais divers",
  OTHER: "Autres",
};

// ============================================================================
// Payment statuses (Module 30)
// ============================================================================

export const PAYMENT_STATUS_LABEL: Record<PaymentStatus, string> = {
  pending: "En attente",
  captured: "Encaissé",
  posted: "Comptabilisé",
  refunded: "Remboursé",
  voided: "Annulé",
  failed: "Échoué",
};

export const PAYMENT_STATUS_VARIANT: Record<PaymentStatus, Variant> = {
  pending: "warning",
  captured: "success",
  posted: "success",
  refunded: "muted",
  voided: "muted",
  failed: "danger",
};

export const PAYMENT_MODE_LABEL: Record<PaymentMode, string> = {
  CASH: "Espèces",
  CARD: "Carte bancaire",
  BANK_TRANSFER: "Virement",
  CHECK: "Chèque",
  CITY_LEDGER: "City ledger",
  VOUCHER: "Bon / avoir",
  ONLINE_GATEWAY: "Paiement en ligne",
};

// ============================================================================
// Invoice statuses (Module 30) — chantier 21
// ============================================================================

export const INVOICE_STATUS_LABEL: Record<InvoiceStatus, string> = {
  draft: "Brouillon",
  issued: "Émise",
  partially_paid: "Partiellement payée",
  paid: "Payée",
  overdue: "En retard",
  cancelled: "Annulée",
  credited: "Avoir",
};

export const INVOICE_STATUS_VARIANT: Record<InvoiceStatus, Variant> = {
  draft: "muted",
  issued: "info",
  partially_paid: "warning",
  paid: "success",
  overdue: "danger",
  cancelled: "muted",
  credited: "gold",
};

// ============================================================================
// Reservation guarantee (Module 9) — chantier 21
// ============================================================================

/**
 * Types réellement acceptés par `TakeGuaranteeAction::ALLOWED_TYPES`
 * (hors `NONE`, qui retire la garantie plutôt que d'en afficher une).
 * M9-12 exige trois alternatives distinctes au blocage bancaire —
 * dépôt en espèces, pré-paiement, caution — que le serveur ne
 * distingue pas : un seul type `DEPOSIT` les couvre toutes, libellé
 * en conséquence plutôt que de choisir arbitrairement l'une des trois.
 * Voir M9 zones ouvertes.
 *
 * Fonctions `t()` plutôt que chaînes en dur : les libellés vivent
 * dans `i18n/{fr,en}.json` (`reservation.guarantee_type.*`), seule
 * source bilingue, et c'est le SEUL point où ils sont consommés —
 * `reservation-create-guarantee-step.tsx` (création) et
 * `reservation-detail-page.tsx` (consultation) passent tous deux par
 * `pickLabel(GUARANTEE_TYPE_LABEL[type], t)`, jamais par une
 * traduction locale dupliquée. Le libellé CARD ne dit jamais
 * « empreinte » : D-026 pose que le blocage bancaire préalable
 * n'existe pas sur ce marché — l'option enregistre une référence de
 * carte, elle ne prétend pas garantir un prélèvement automatique.
 */
export const GUARANTEE_TYPE_LABEL: Record<
  Exclude<GuaranteeType, "NONE">,
  (t: (key: string) => string) => string
> = {
  CARD: (t) => t("reservation.guarantee_type.CARD"),
  DEPOSIT: (t) => t("reservation.guarantee_type.DEPOSIT"),
  AGENCY: (t) => t("reservation.guarantee_type.AGENCY"),
};

// ============================================================================
// POS (Module 19)
// ============================================================================

export const POS_SALE_STATUS_LABEL: Record<PosSaleStatus, string> = {
  open: "En cours",
  paid: "Encaissée",
  transferred_to_folio: "Transférée sur le folio",
  cancelled: "Annulée",
};

export const POS_SALE_STATUS_VARIANT: Record<PosSaleStatus, Variant> = {
  open: "info",
  paid: "success",
  transferred_to_folio: "success",
  cancelled: "muted",
};

export const POS_SALE_CHANNEL_LABEL: Record<PosSaleChannel, string> = {
  DIRECT: "Sur place",
  ROOM_CHARGE: "Folio chambre",
  WALK_IN: "Comptoir",
};

export const POS_TABLE_STATUS_LABEL = {
  free: "Libre",
  occupied: "Occupée",
  reserved: "Réservée",
  dirty: "À nettoyer",
} as const;

export const POS_TABLE_STATUS_VARIANT = {
  free: "success",
  occupied: "info",
  reserved: "warning",
  dirty: "muted",
} as const satisfies Record<keyof typeof POS_TABLE_STATUS_LABEL, Variant>;

// ============================================================================
// Maintenance (Module 16)
// ============================================================================

export const MAINTENANCE_PRIORITY_LABEL: Record<MaintenancePriority, string> = {
  LOW: "Basse",
  NORMAL: "Normale",
  HIGH: "Haute",
  URGENT: "Urgente",
};

export const MAINTENANCE_PRIORITY_VARIANT: Record<MaintenancePriority, Variant> = {
  LOW: "muted",
  NORMAL: "info",
  HIGH: "warning",
  URGENT: "danger",
};

export const MAINTENANCE_STATUS_LABEL: Record<MaintenanceTicketStatus, string> = {
  OPEN: "Ouvert",
  IN_PROGRESS: "En cours",
  RESOLVED: "Résolu",
  CLOSED: "Clôturé",
  CANCELLED: "Annulé",
};

export const MAINTENANCE_STATUS_VARIANT: Record<MaintenanceTicketStatus, Variant> = {
  OPEN: "info",
  IN_PROGRESS: "warning",
  RESOLVED: "success",
  CLOSED: "muted",
  CANCELLED: "muted",
};

// ============================================================================
// Housekeeping (Module 15)
// ============================================================================

export const HOUSEKEEPING_STATUS_LABEL: Record<HousekeepingTaskStatus, string> = {
  PENDING: "À faire",
  IN_PROGRESS: "En cours",
  COMPLETED: "Terminée",
  INSPECTED: "Inspectée",
  CANCELLED: "Annulée",
};

export const HOUSEKEEPING_STATUS_VARIANT: Record<HousekeepingTaskStatus, Variant> = {
  PENDING: "muted",
  IN_PROGRESS: "info",
  COMPLETED: "success",
  INSPECTED: "success",
  CANCELLED: "muted",
};

export const HOUSEKEEPING_PRIORITY_LABEL: Record<HousekeepingTaskPriority, string> = {
  LOW: "Basse",
  NORMAL: "Normale",
  HIGH: "Haute",
  URGENT: "Urgente",
};

// ============================================================================
// Guest (Module 24)
// ============================================================================

export const GUEST_TYPE_LABEL: Record<GuestType, string> = {
  INDIVIDUAL: "Particulier",
  CORPORATE: "Entreprise",
  AGENCY: "Agence",
};

// ============================================================================
// Subscription (Module 7)
// ============================================================================

export const SAAS_SUBSCRIPTION_STATUS_LABEL: Record<SaasSubscriptionStatus, string> = {
  trial: "Essai",
  active: "Actif",
  past_due: "Paiement en retard",
  suspended: "Suspendu",
  cancelled: "Annulé",
};

export const SAAS_SUBSCRIPTION_STATUS_VARIANT: Record<SaasSubscriptionStatus, Variant> = {
  trial: "info",
  active: "success",
  past_due: "warning",
  suspended: "danger",
  cancelled: "muted",
};

// ============================================================================
// Booking channels (Module 9)
// ============================================================================

export const RESERVATION_CHANNEL_LABEL: Record<ReservationSource, string> = {
  DIRECT: "Direct",
  PHONE: "Téléphone",
  EMAIL: "E-mail",
  BOOKING_ENGINE: "Site Web",
  CHANNEL_MANAGER: "Channel Manager",
  OTA: "OTA",
  WALK_IN: "Walk-in",
  CORPORATE: "Entreprise",
  TRAVEL_AGENT: "Agence de voyage",
};

export const RESERVATION_CHANNEL_VARIANT: Record<ReservationSource, Variant> = {
  DIRECT: "info",
  PHONE: "muted",
  EMAIL: "muted",
  BOOKING_ENGINE: "info",
  CHANNEL_MANAGER: "info",
  OTA: "gold",
  WALK_IN: "success",
  CORPORATE: "info",
  TRAVEL_AGENT: "info",
};

// ============================================================================
// Inventory (Module 34)
// ============================================================================

/**
 * Audit M34 — every label / variant for the inventory module lives here.
 * Pages consume via `@/presentation/status/status-registry`, never by
 * re-declaring local `STOCK_MOVEMENT_LABELS` objects. The four
 * previous local registries (`STOCK_MOVEMENT_LABELS`,
 * `WAREHOUSE_KIND_LABELS`, `STOCK_ITEM_KIND_LABELS`,
 * `INVENTORY_COUNT_STATUS_LABELS`) lived in
 * `presentation/formatters.ts`; that file kept the legacy constants
 * exported as deprecated proxies for the few non-status callers
 * (icons, currency formatters) until every consumer is migrated.
 */

export const STOCK_ITEM_KIND_LABEL: Record<StockItemKind, string> = {
  FOOD: "Alimentation",
  BEVERAGE: "Boisson",
  CONSUMABLE: "Consommable",
  SPARE_PART: "Pièce détachée",
  LINEN: "Linge",
  OTHER: "Autre",
};

export const STOCK_ITEM_KIND_VARIANT: Record<StockItemKind, Variant> = {
  FOOD: "success",
  BEVERAGE: "info",
  CONSUMABLE: "neutral",
  SPARE_PART: "warning",
  LINEN: "muted",
  OTHER: "muted",
};

export const UNIT_LABEL: Record<Unit, string> = {
  KG: "kg",
  G: "g",
  L: "L",
  CL: "cl",
  UNIT: "unité",
  BOTTLE: "bouteille",
  CASE: "carton",
  HOUR: "heure",
  OTHER: "—",
};

export const WAREHOUSE_KIND_LABEL: Record<WarehouseKind, string> = {
  KITCHEN: "Cuisine",
  BAR: "Bar",
  PASTRY: "Pâtisserie",
  ECONOMAT: "Économat",
  TECHNIQUE: "Stock technique",
  MINIBAR_STOCK: "Stock minibar",
  HOUSEKEEPING: "Housekeeping",
  OTHER: "Autre",
};

export const WAREHOUSE_KIND_VARIANT: Record<WarehouseKind, Variant> = {
  KITCHEN: "success",
  BAR: "info",
  PASTRY: "gold",
  ECONOMAT: "neutral",
  TECHNIQUE: "warning",
  MINIBAR_STOCK: "info",
  HOUSEKEEPING: "muted",
  OTHER: "muted",
};

export const STOCK_MOVEMENT_LABEL: Record<StockMovementType, string> = {
  PURCHASE_RECEIPT: "Réception fournisseur",
  SALE_CONSUMPTION: "Vente",
  MINIBAR_CONSUMPTION: "Minibar",
  MAINTENANCE_CONSUMPTION: "Maintenance",
  ROOM_SERVICE_CONSUMPTION: "Room service",
  TRANSFER_OUT: "Transfert sortant",
  TRANSFER_IN: "Transfert entrant",
  INVENTORY_ADJUSTMENT: "Ajustement inventaire",
  WASTAGE: "Perte / casse",
  RETURN_TO_SUPPLIER: "Retour fournisseur",
  OPENING_BALANCE: "Stock initial",
};

export const STOCK_MOVEMENT_VARIANT: Record<StockMovementType, Variant> = {
  PURCHASE_RECEIPT: "success",
  SALE_CONSUMPTION: "info",
  MINIBAR_CONSUMPTION: "info",
  MAINTENANCE_CONSUMPTION: "warning",
  ROOM_SERVICE_CONSUMPTION: "info",
  TRANSFER_OUT: "neutral",
  TRANSFER_IN: "neutral",
  INVENTORY_ADJUSTMENT: "warning",
  WASTAGE: "danger",
  RETURN_TO_SUPPLIER: "danger",
  OPENING_BALANCE: "muted",
};

/**
 * Returns "in" or "out" depending on the signed quantity of a movement.
 * Centralised so dashboards and badge columns never disagree.
 */
export function stockMovementDirection(
  quantity: string | number,
): "in" | "out" | "neutral" {
  const v = Number(quantity);
  if (v > 0) return "in";
  if (v < 0) return "out";
  return "neutral";
}

export function stockMovementVariant(quantity: string | number): Variant {
  const dir = stockMovementDirection(quantity);
  return dir === "in" ? "success" : dir === "out" ? "warning" : "muted";
}

export const STOCK_TRANSFER_STATUS_LABEL: Record<StockTransferStatus, string> = {
  DRAFT: "Brouillon",
  IN_TRANSIT: "En cours",
  COMPLETED: "Effectué",
  CANCELLED: "Annulé",
};

export const STOCK_TRANSFER_STATUS_VARIANT: Record<StockTransferStatus, Variant> = {
  DRAFT: "muted",
  IN_TRANSIT: "info",
  COMPLETED: "success",
  CANCELLED: "danger",
};

export const INVENTORY_COUNT_STATUS_LABEL: Record<InventoryCountStatus, string> = {
  DRAFT: "Brouillon",
  IN_PROGRESS: "Saisie en cours",
  AWAITING_VALIDATION: "À valider",
  VALIDATED: "Validé",
  CANCELLED: "Annulé",
};

export const INVENTORY_COUNT_STATUS_VARIANT: Record<InventoryCountStatus, Variant> = {
  DRAFT: "muted",
  IN_PROGRESS: "info",
  AWAITING_VALIDATION: "warning",
  VALIDATED: "success",
  CANCELLED: "danger",
};

export const VALUATION_METHOD_LABEL: Record<ValuationMethod, string> = {
  AVG_COST: "Coût moyen pondéré",
  FIFO: "Premier entré, premier sorti",
  LIFO: "Dernier entré, premier sorti",
  STANDARD: "Coût standard",
};