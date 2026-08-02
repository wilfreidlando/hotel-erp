/**
 * Reservation state machine — mirror of backend {@see \App\Domain\Reservation\Models\ReservationStatus::canTransitionTo}.
 *
 * Used to enable/disable UI buttons based on the current reservation status.
 * Keep in sync with the backend enum when adding new statuses.
 */

export const RESERVATION_STATUSES = [
  "DRAFT",
  "PENDING",
  "CONFIRMED",
  "GUARANTEED",
  "CHECKED_IN",
  "CHECKED_OUT",
  "NO_SHOW",
  "CANCELLED",
  "ARCHIVED",
] as const;

export type ReservationStatus = (typeof RESERVATION_STATUSES)[number];

export const RESERVATION_STATUS_LABEL: Record<ReservationStatus, string> = {
  DRAFT: "Brouillon",
  PENDING: "En attente",
  CONFIRMED: "Confirmée",
  GUARANTEED: "Garantie",
  CHECKED_IN: "Arrivée",
  CHECKED_OUT: "Parti",
  NO_SHOW: "No-show",
  CANCELLED: "Annulée",
  ARCHIVED: "Archivée",
};

export const RESERVATION_STATUS_VARIANT: Record<
  ReservationStatus,
  "default" | "info" | "success" | "warning" | "danger"
> = {
  DRAFT: "default",
  PENDING: "info",
  CONFIRMED: "info",
  GUARANTEED: "success",
  CHECKED_IN: "success",
  CHECKED_OUT: "default",
  NO_SHOW: "danger",
  CANCELLED: "danger",
  ARCHIVED: "default",
};

export type ReservationAction =
  | "confirm"
  | "guarantee"
  | "checkIn"
  | "checkOut"
  | "cancel"
  | "noShow"
  | "archive";

const TRANSITIONS: Record<ReservationStatus, ReservationAction[]> = {
  DRAFT: ["confirm", "cancel"],
  PENDING: ["confirm", "cancel"],
  CONFIRMED: ["guarantee", "checkIn", "noShow", "cancel"],
  GUARANTEED: ["checkIn", "noShow", "cancel"],
  CHECKED_IN: ["checkOut", "noShow"],
  CHECKED_OUT: ["archive"],
  NO_SHOW: ["archive"],
  CANCELLED: [],
  ARCHIVED: [],
};

/**
 * Returns the actions the operator can perform given the current status.
 *
 * Mirrors `ReservationStatus::canTransitionTo()` on the backend. If a
 * status is added to the backend, add it here AND in {@link RESERVATION_STATUS_LABEL}
 * + {@link RESERVATION_STATUS_VARIANT}.
 */
export function availableReservationActions(
  status: ReservationStatus,
): ReservationAction[] {
  return TRANSITIONS[status] ?? [];
}

export function canPerformReservationAction(
  status: ReservationStatus,
  action: ReservationAction,
): boolean {
  return availableReservationActions(status).includes(action);
}