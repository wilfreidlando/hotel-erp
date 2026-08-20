/**
 * Maintenance tickets repository contract.
 * See ReservationsRepository for the ADR-0014 §3.5 contract rationale.
 */
import type {
  MaintenanceTicket,
  MaintenanceTicketStatus,
  OpenMaintenanceTicketInput,
  UUID,
} from "@hotel-erp/domain-types";
import type { Paginated, Query } from "../core/repository";

export interface MaintenanceRepository {
  findById(id: UUID): Promise<MaintenanceTicket | null>;
  list(query?: Query<MaintenanceTicket>): Promise<Paginated<MaintenanceTicket>>;
  watch(query?: Query<MaintenanceTicket>): AsyncIterable<MaintenanceTicket[]>;

  /**
   * Chantier 5, Lot 5 — verbe de création manquant (M16-É5) : le
   * contrat n'exposait que les transitions d'état, jamais l'ouverture
   * d'un ticket elle-même.
   */
  create(input: OpenMaintenanceTicketInput): Promise<MaintenanceTicket>;

  /**
   * F1-T2 bis — state-machine mutations. The HTTP impl posts directly;
   * the PowerSync impl writes locally + queues a sync mutation.
   */
  start(input: { id: UUID; actor_id?: string }): Promise<MaintenanceTicket>;
  resolve(input: { id: UUID; resolution: string; actor_id?: string }): Promise<MaintenanceTicket>;
  close(input: { id: UUID; actor_id?: string }): Promise<MaintenanceTicket>;
  cancel(input: { id: UUID; reason?: string; actor_id?: string }): Promise<MaintenanceTicket>;
  updateStatus(input: { id: UUID; status: MaintenanceTicketStatus; actor_id?: string }): Promise<MaintenanceTicket>;
}