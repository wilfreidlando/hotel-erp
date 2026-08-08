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

// Sprint F1-T2 — Folios repository contract + HTTP/PowerSync impls
// so the (terminal) UI can post charges / record payments / close
// folios offline-first (cf. Sprint M2-T4 / F2-T2).
export type { FoliosRepository } from "./folios/folios.repository";
export { HttpFoliosRepository } from "./folios/http-folios.repository";
export { PowerSyncFoliosRepository } from "./folios/powersync-folios.repository";
export { availableFolioStatusActions } from "./folios/folios.repository";

// Sprint 0.6 — POS, Purchasing, Inventory, Housekeeping, Services.
// Each domain exposes a typed contract + an HTTP implementation. The
// POS and Inventory domains additionally have a PowerSync
// implementation for the (terminal) mode (F&B / warehouse kiosks).
export type { PosRepository } from "./pos/pos.repository";
export { HttpPosRepository } from "./pos/http-pos.repository";
export { PowerSyncPosRepository } from "./pos/powersync-pos.repository";

export type { PurchasingRepository } from "./purchasing/purchasing.repository";
export { HttpPurchasingRepository } from "./purchasing/http-purchasing.repository";

export type { InventoryRepository } from "./inventory/inventory.repository";
export { HttpInventoryRepository } from "./inventory/http-inventory.repository";
export { PowerSyncInventoryRepository } from "./inventory/powersync-inventory.repository";

export type { HousekeepingRepository } from "./housekeeping/housekeeping.repository";
export { HttpHousekeepingRepository } from "./housekeeping/http-housekeeping.repository";

export type { ServicesRepository } from "./services/services.repository";
export { HttpServicesRepository } from "./services/http-services.repository";
