/**
 * Public surface of `@hotel-erp/domain-types`.
 *
 * All domain types used by both the API client and the UI live here.
 * They mirror the Laravel resources in
 * `hotel-erp-api/app/Http/Resources/` and the enums in
 * `hotel-erp-api/app/Domain/<Context>/Models/`.
 *
 * Module layout:
 *   common.ts         — shared envelope types (ApiResponse, ApiError, …)
 *   identity.ts       — Module 4 (User, LoginResponse, MFA, …)
 *   establishment.ts  — Module 1 (Group, Brand, Establishment, …)
 *   room.ts           — Module 2 (Room, RoomStatus, …)
 *   room-category.ts  — Module 3 (RoomCategory, RoomCategoryPhoto, …)
 *   configuration.ts  — Module 6 (Policy, DocumentSequence, …)
 *   tarification.ts   — Module 8 (RatePlan, DailyRate, FloorPrice, YieldRule, PromoCode) — RatePeriod/Tax vivent dans configuration.ts
 *   reservation.ts    — Module 9 (Reservation, ReservationLine, Availability, …)
 *   check-in.ts       — Module 14 + X2 (CheckIn, CheckOut, Shift, MainCourante)
 *   housekeeping.ts   — Module 15 (HousekeepingTask, …)
 *   maintenance.ts    — Module 16 (MaintenanceTicket, …)
 *   subscription.ts   — Module 7 (SubscriptionPlan, …)
 *   folio.ts          — X1 (Folio, FolioLine, …) — central billing aggregate
 *   guest.ts          — Module 24 (Guest, GuestPreference, Blacklist)
 *
 * Naming convention:
 *   - Wire format values are snake_case (matches PHP enums' string values).
 *   - TypeScript case names use SCREAMING_SNAKE_CASE for PHP-style enums.
 *   - The single source of truth lives in the backend — never hand-edit
 *     these without updating the corresponding PHP type.
 */

export * from "./common";
export * from "./identity";
export * from "./establishment";
export * from "./group";
export * from "./group-dashboard";
export * from "./room";
export * from "./room-category";
export * from "./configuration";
export * from "./tarification";
export * from "./reservation";
export * from "./partner";
export * from "./check-in";
export * from "./housekeeping";
export * from "./maintenance";
export * from "./subscription";
export * from "./support";
export * from "./folio";
export * from "./guest";
export * from "./billing";
export * from "./pos";
export * from "./services";
export * from "./platform";
export * from "./integration";
export * from "./inventory";
export * from "./purchasing";
export * from "./survey";
export * from "./workflow-execution";
// Legacy _compatibility shim — removed; types migrated to their canonical modules.
export * from "./documents";
export * from "./media";
