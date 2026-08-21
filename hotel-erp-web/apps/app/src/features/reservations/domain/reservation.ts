/**
 * Reservation state machine — mirror of backend {@see \App\Domain\Reservation\Models\ReservationStatus::canTransitionTo}.
 *
 * Used to enable/disable UI buttons based on the current reservation status.
 * Keep in sync with the backend enum when adding new statuses.
 *
 * Chantier 22 (M9-É14) — corrigé : `RESERVATION_STATUS_LABEL` et
 * `RESERVATION_STATUS_VARIANT` étaient déclarés ici en doublon du
 * registre canonique (`@/presentation/status/status-registry`) — seul
 * consommateur (`reservation-folio-page.tsx`) migré vers le registre.
 * `ARCHIVED` reste dans `RESERVATION_STATUSES` : c'est un statut
 * inventé côté front, jamais émis par le backend (absent de
 * `App\Domain\Reservation\Models\ReservationStatus`) — ni corrigé ni
 * supprimé ici, hors périmètre de cette correction (aucune
 * réservation réelle ne portera jamais ce statut).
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
  // Chantier 22 — 9e statut backend réel (M1-14, D-057) : ajouté ici
  // pour que la state machine miroir reste assignable depuis
  // `@hotel-erp/domain-types` ReservationStatus (qui le porte
  // désormais) et pour exposer les bonnes actions (voir TRANSITIONS
  // plus bas).
  "PENDING_REALLOCATION",
] as const;

export type ReservationStatus = (typeof RESERVATION_STATUSES)[number];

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
  // Chantier 22 (M9-É14) — mirroir exact de
  // `ReservationStatus::canTransitionTo()` pour PENDING_REALLOCATION :
  // CONFIRMED, GUARANTEED, CHECKED_IN, CANCELLED, NO_SHOW. Pas de
  // checkOut (jamais atteint sans passer par CHECKED_IN) ni d'archive
  // (statut non terminal).
  PENDING_REALLOCATION: ["confirm", "guarantee", "checkIn", "cancel", "noShow"],
};

/**
 * Returns the actions the operator can perform given the current status.
 *
 * Mirrors `ReservationStatus::canTransitionTo()` on the backend. If a
 * status is added to the backend, add it here AND in the canonical
 * status registry (`@/presentation/status/status-registry`).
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