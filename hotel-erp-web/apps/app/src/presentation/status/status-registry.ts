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
  GuestType,
  HousekeepingTaskPriority,
  HousekeepingTaskStatus,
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
  SUSPENDED: "Suspendu",
};

export const FOLIO_STATUS_VARIANT: Record<FolioStatus, Variant> = {
  OPEN: "info",
  CLOSED: "success",
  SUSPENDED: "warning",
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