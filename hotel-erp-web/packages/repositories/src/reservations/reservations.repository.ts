/**
 * Reservations repository contract.
 *
 * ADR-0014 §3.5 — every page / hook consumes data through a
 * `Repository` interface. The concrete implementation is chosen once
 * per route group (backoffice → HTTP, terminal → PowerSync).
 *
 * Sprint F1-T2 — added the three write operations needed for offline-
 * first check-in/out (PowerSync impl). HTTP impl writes to the backend
 * directly; PowerSync impl writes locally then queues a sync row.
 */
import type { CreateReservationInput, Reservation, UUID } from "@hotel-erp/domain-types";
import type { Paginated, Query } from "../core/repository";

export interface CheckInArgs {
  id: UUID;
  room_id: UUID;
  idempotency_key?: string;
  expected_check_out_time?: string;
}

export interface CheckOutArgs {
  id: UUID;
  idempotency_key?: string;
  notes?: string;
}

export interface MarkNoShowArgs {
  id: UUID;
  reason: string;
  idempotency_key?: string;
}

export interface ReservationsRepository {
  findById(id: UUID): Promise<Reservation | null>;
  list(query?: Query<Reservation>): Promise<Paginated<Reservation>>;
  watch(query?: Query<Reservation>): AsyncIterable<Reservation[]>;

  /**
   * Chantier 5, Lot 7 — verbe de création manquant côté hors-ligne
   * (M9-É8) : le contrat n'exposait que les transitions post-création
   * (check-in/check-out/no-show), jamais la prise de réservation
   * elle-même.
   */
  create(input: CreateReservationInput): Promise<Reservation>;

  /**
   * Sprint F1-T2 — check-in mutation. Returns the updated reservation
   * (locally mutated for PowerSync, server response for HTTP).
   */
  checkIn(args: CheckInArgs): Promise<Reservation>;

  /**
   * Sprint F1-T2 — check-out mutation.
   */
  checkOut(args: CheckOutArgs): Promise<Reservation>;

  /**
   * Sprint F1-T2 — mark a reservation as no-show (Sprint M2-T6).
   */
  markNoShow(args: MarkNoShowArgs): Promise<Reservation>;
}