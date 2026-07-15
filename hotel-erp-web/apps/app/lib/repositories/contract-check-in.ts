/**
 * Check-in / Check-out + Shift + Main courante repository contract.
 *
 * Mirrors `ReservationsRepository`. Powers the front-desk screens in
 * `(terminal)` — the terminal route group currently binds an
 * `HttpCheckInRepository`, the future `PowerSyncCheckInRepository`
 * will swap in for offline reception kiosks (Vol.3 §10.2).
 */

import type {
  CheckIn,
  CheckInWithReservation,
  CheckOut,
  CloseShiftInput,
  HandoverShiftInput,
  MainCouranteEntry,
  OpenShiftInput,
  PerformCheckInInput,
  PerformCheckOutInput,
  RecordMainCouranteEntryInput,
  Shift,
  UUID,
} from "@hotel-erp/domain-types";
import type {
  ListCheckInsArgs,
  ListShiftsArgs,
} from "@hotel-erp/api-client";

export type { ListCheckInsArgs, ListShiftsArgs };

export interface ListCheckOutsArgs {
  establishment_id?: UUID;
  reservation_id?: UUID;
  page?: number;
  per_page?: number;
}

export interface GetCheckInArgs {
  id: UUID;
}

export interface GetCheckOutArgs {
  id: UUID;
}

export interface GetShiftArgs {
  id: UUID;
}

export interface HandoverShiftArgs {
  id: UUID;
  input: HandoverShiftInput;
}

export interface CloseShiftArgs {
  id: UUID;
  input: CloseShiftInput;
}

export interface RecordMainCouranteArgs {
  shift_id: UUID;
  input: RecordMainCouranteEntryInput;
}

export interface ListMainCouranteArgs {
  shift_id: UUID;
  requires_acknowledgement?: boolean;
}

/**
 * Contract every check-in repository must satisfy.
 */
export interface CheckInRepository {
  // Check-in
  performCheckIn(input: PerformCheckInInput): Promise<CheckIn>;
  listCheckIns(args?: ListCheckInsArgs): Promise<CheckIn[]>;
  getCheckIn(args: GetCheckInArgs): Promise<CheckInWithReservation>;

  // Check-out
  performCheckOut(input: PerformCheckOutInput): Promise<CheckOut>;
  listCheckOuts(args?: ListCheckOutsArgs): Promise<CheckOut[]>;
  getCheckOut(args: GetCheckOutArgs): Promise<CheckOut>;

  // Shift
  openShift(input: OpenShiftInput): Promise<Shift>;
  listShifts(args?: ListShiftsArgs): Promise<Shift[]>;
  getCurrentShift(): Promise<Shift | null>;
  getShift(args: GetShiftArgs): Promise<Shift>;
  handoverShift(args: HandoverShiftArgs): Promise<Shift>;
  closeShift(args: CloseShiftArgs): Promise<Shift>;

  // Main courante
  recordMainCouranteEntry(args: RecordMainCouranteArgs): Promise<MainCouranteEntry>;
  listMainCourante(args: ListMainCouranteArgs): Promise<MainCouranteEntry[]>;
}