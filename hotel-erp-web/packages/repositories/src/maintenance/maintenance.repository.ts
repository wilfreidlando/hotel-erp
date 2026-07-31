/**
 * Maintenance tickets repository contract.
 * See ReservationsRepository for the ADR-0014 §3.5 contract rationale.
 */
import type { MaintenanceTicket, UUID } from "@hotel-erp/domain-types";
import type { Paginated, Query } from "../core/repository";

export interface MaintenanceRepository {
  findById(id: UUID): Promise<MaintenanceTicket | null>;
  list(query?: Query<MaintenanceTicket>): Promise<Paginated<MaintenanceTicket>>;
  watch(query?: Query<MaintenanceTicket>): AsyncIterable<MaintenanceTicket[]>;
}