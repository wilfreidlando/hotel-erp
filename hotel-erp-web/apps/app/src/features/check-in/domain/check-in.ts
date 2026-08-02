/**
 * Check-in/out state machine — operates at the intersection of Reservation
 * status + Room status. Mirrors the backend `CheckInOutController` flow:
 *
 *  CONFIRMED  --check-in-->  CHECKED_IN  --check-out-->  CHECKED_OUT
 *                                |
 *                                +-- Folio OPEN --> CLOSED (balance=0)
 *                                +-- Room VACANT_CLEAN --> OCCUPIED_CLEAN
 *                                            --> VACANT_DIRTY (check-out)
 *
 * This helper is intentionally simpler than the Reservation state machine:
 * it only flags whether a given (reservationStatus, roomAssignment) tuple
 * allows the check-in / check-out action.
 */

import type { ReservationStatus } from "../../reservations/domain/reservation";

export type CheckInOutAction =
  | "checkIn"
  | "checkOut"
  | "earlyCheckin"
  | "lateCheckout"
  | "noShow"
  | "markInHouse";

export const CHECK_IN_OUT_LABEL: Record<CheckInOutAction, string> = {
  checkIn: "Enregistrer arrivée",
  checkOut: "Enregistrer départ",
  earlyCheckin: "Early check-in (frais)",
  lateCheckout: "Late check-out (frais)",
  noShow: "Marquer no-show",
  markInHouse: "Marquer présent en chambre",
};

export function canCheckIn(reservationStatus: ReservationStatus): boolean {
  return reservationStatus === "CONFIRMED" || reservationStatus === "GUARANTEED";
}

export function canCheckOut(reservationStatus: ReservationStatus): boolean {
  return reservationStatus === "CHECKED_IN";
}

export function canMarkNoShow(reservationStatus: ReservationStatus): boolean {
  return (
    reservationStatus === "CONFIRMED" ||
    reservationStatus === "GUARANTEED" ||
    reservationStatus === "CHECKED_IN"
  );
}

export function availableCheckInOutActions(
  reservationStatus: ReservationStatus,
): CheckInOutAction[] {
  const actions: CheckInOutAction[] = [];
  if (canCheckIn(reservationStatus)) {
    actions.push("checkIn", "earlyCheckin", "noShow");
  }
  if (canCheckOut(reservationStatus)) {
    actions.push("checkOut", "lateCheckout", "noShow", "markInHouse");
  }
  return actions;
}

export function canPerformCheckInOutAction(
  reservationStatus: ReservationStatus,
  action: CheckInOutAction,
): boolean {
  return availableCheckInOutActions(reservationStatus).includes(action);
}