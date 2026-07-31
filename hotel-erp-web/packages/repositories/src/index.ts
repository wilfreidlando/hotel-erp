export {
  type Repository,
  type ObservableRepository,
  type Query,
  type Paginated,
} from "./core/repository";

export type {
  RoomsRepository,
} from "./rooms/rooms.repository";
export { HttpRoomsRepository } from "./rooms/http-rooms.repository";
export { PowerSyncRoomsRepository } from "./rooms/powersync-rooms.repository";

export type {
  EstablishmentsRepository,
} from "./establishments/establishments.repository";
export { HttpEstablishmentsRepository } from "./establishments/http-establishments.repository";

// Sprint B4 — Reservations + Maintenance repositories (terminal
// offline-first). Wired via RepositoryProvider in (backoffice|terminal)
// mode. The HTTP impl is used for the back-office, the PowerSync
// impl is used for the terminal (reception desk + maintenance tech).
export type { ReservationsRepository } from "./reservations/reservations.repository";
export { HttpReservationsRepository } from "./reservations/http-reservations.repository";
export { PowerSyncReservationsRepository } from "./reservations/powersync-reservations.repository";

export type { MaintenanceRepository } from "./maintenance/maintenance.repository";
export { HttpMaintenanceRepository } from "./maintenance/http-maintenance.repository";
export { PowerSyncMaintenanceRepository } from "./maintenance/powersync-maintenance.repository";
