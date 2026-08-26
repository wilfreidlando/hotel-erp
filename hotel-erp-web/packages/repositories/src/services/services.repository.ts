/**
 * Services (Modules 17 / 18 / 20 / 21 / 22 / 23) repository contract.
 *
 * Read-mostly for the backoffice; the service-order writes happen
 * from the room-service terminal (Module 20) and the spa kiosk
 * (Module 21), both of which need offline-first (see
 * `PowerSyncServicesRepository`).
 */
import type {
  ConferenceBooking,
  Event,
  LaundryOrder,
  MinibarConsumption,
  ServiceOrder,
  SpaBooking,
} from "@hotel-erp/domain-types";
import type { Paginated, Query } from "../core/repository";

export interface ServicesRepository {
  // ---- Room service (Module 20) -----------------------------------------
  listRoomServiceOrders(
    query?: Query<ServiceOrder>,
  ): Promise<Paginated<ServiceOrder>>;

  // M20-É6 / D-066 — write enqueue. The PowerSync repository buffers
  // the create into `pending_mutations` and drains it on reconnect.
  createRoomServiceOrder(
    input: unknown,
    actorUserId: string,
  ): Promise<{ id: string }>;

  // ---- Minibar (Module 17) ----------------------------------------------
  listMinibarConsumptions(
    query?: Query<MinibarConsumption>,
  ): Promise<Paginated<MinibarConsumption>>;

  // M17-É6 — write enqueue for housekeeping declarations. Same
  // PowerSync pattern as room service.
  declareMinibarConsumption(
    input: unknown,
    actorUserId: string,
  ): Promise<{ id: string }>;

  // ---- Laundry (Module 18) ---------------------------------------------
  listLaundryOrders(
    query?: Query<LaundryOrder>,
  ): Promise<Paginated<LaundryOrder>>;

  // ---- Spa (Module 21) --------------------------------------------------
  listSpaBookings(query?: Query<SpaBooking>): Promise<Paginated<SpaBooking>>;

  // ---- Conference (Module 22) ------------------------------------------
  listConferenceBookings(
    query?: Query<ConferenceBooking>,
  ): Promise<Paginated<ConferenceBooking>>;

  // ---- Events (Module 23) ----------------------------------------------
  listEvents(query?: Query<Event>): Promise<Paginated<Event>>;
}