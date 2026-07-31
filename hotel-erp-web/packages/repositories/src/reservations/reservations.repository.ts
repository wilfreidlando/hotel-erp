/**
 * Reservations repository contract.
 *
 * ADR-0014 §3.5 — every page / hook consumes data through a
 * `Repository` interface. The concrete implementation is chosen once
 * per route group (backoffice → HTTP, terminal → PowerSync).
 */
import type { Reservation, UUID } from "@hotel-erp/domain-types";
import type { Paginated, Query } from "../core/repository";

export interface ReservationsRepository {
  findById(id: UUID): Promise<Reservation | null>;
  list(query?: Query<Reservation>): Promise<Paginated<Reservation>>;
  watch(query?: Query<Reservation>): AsyncIterable<Reservation[]>;
}