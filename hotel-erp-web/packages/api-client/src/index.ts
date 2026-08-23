/**
 * Public surface of `@hotel-erp/api-client`.
 *
 * Layered architecture (bottom-up):
 *   1. `http-client.ts` — the transport (fetch + ApiError + token/locale/tenant).
 *   2. `modules/<bounded-context>.ts` — one client per Vol.3 bounded context.
 *   3. `client.ts` — `HotelErpClient` facade that aggregates every module.
 *   4. (this file) — barrel re-exports.
 *
 * Pages should import from `@hotel-erp/api-client` (this barrel).
 * Internal modules are reserved for tooling and tests.
 */

// Transport layer
export { ApiError, BackendEndpointNotImplementedError, HttpClient } from "./http-client";
export type { HttpClientOptions } from "./http-client";

// Facade
export { HotelErpClient } from "./client";

// Module clients — re-exported for tooling that wants to instantiate one
// in isolation (e.g. a Storybook story exercising only the Rooms client).
export { AuthClient } from "./modules/auth";
export type {
  LoginArgs,
  MfaChallengeArgs,
  ListUsersArgs,
  CreateUserArgs,
  UpdateUserArgs,
  ChangePasswordArgs,
  SignupArgs,
  SignupResult,
  SignupTenant,
} from "./modules/auth";

export { EstablishmentsClient } from "./modules/establishments";
export type {
  ListGroupsArgs,
  ListBrandsArgs,
  ListEstablishmentsArgs,
  ListDepartmentsArgs,
  ListTerminalsArgs,
  AddHotelToGroupArgs,
  AddHotelToGroupResult,
  TerminalStateDTO,
  TerminalArrivalDTO,
  EstablishmentSetupView,
  SetupRequirementState,
} from "./modules/establishments";
export type {
  GroupDashboard,
  GroupLoginResponse,
  GroupMe,
  GroupProfile,
  UpdateGroupProfileInput,
} from "@hotel-erp/domain-types";

// Portail groupe (siège client) — `/api/v1/group/*`. Structurellement
// séparé de `EstablishmentsClient` par ADR-0031. Le périmètre est
// résolu côté serveur (en-tête `X-Group-Id` ou rattachement user).
export { GroupClient } from "./modules/group";
export type { GroupLoginArgs } from "./modules/group";

export { RoomsClient } from "./modules/rooms";
export type { ListRoomsArgs, GetRackArgs } from "./modules/rooms";

export { ConfigurationClient } from "./modules/configuration";
export type {
  ListPoliciesArgs,
  ListDocumentSequencesArgs,
  ListPaymentMethodsArgs,
  ListRatePeriodsArgs,
  ListTaxesArgs,
} from "./modules/configuration";

export { IntegrationsClient } from "./modules/integrations";
export type { ListIntegrationsArgs, ListIncidentsArgs } from "./modules/integrations";

export { SubscriptionClient } from "./modules/subscription";

export { MaintenanceClient } from "./modules/maintenance";
export type { ListMaintenanceTicketsArgs } from "./modules/maintenance";
export { HousekeepingClient } from "./modules/housekeeping";
export { RoomCategoriesClient } from "./modules/room-categories";
export { AuditClient } from "./modules/audit";
export type { ListAuditLogArgs } from "./modules/audit";
export {
  WhatsAppClient,
  type CreateWhatsAppTemplateInput,
  type UpdateWhatsAppTemplateInput,
  type WhatsAppTemplate,
} from "./modules/whatsapp";

export { PowerSyncClient } from "./modules/power-sync";
export type { PowerSyncCredentialsResponse } from "./modules/power-sync";

export { ReservationsClient } from "./modules/reservations";
export type {
  GuestSearchResult,
  ListReservationAuditArgs,
  ListReservationsArgs,
} from "./modules/reservations";

export { CheckInClient } from "./modules/check-in";
export type { ListCheckInsArgs, ListShiftsArgs } from "./modules/check-in";

export { RatePlansClient } from "./modules/rate-plans";

export { BillingClient } from "./modules/billing";

export { PosClient } from "./modules/pos";

export { ServicesClient } from "./modules/services";

export { PlatformClient } from "./modules/platform";

export { VendorClient } from "./modules/vendor";
export type {
  VendorStaffMember,
  VendorRoleValue,
  InviteVendorStaffArgs,
  UpdateVendorStaffArgs,
} from "./modules/vendor";

export { SupportClient } from "./modules/support";
export type { ListSupportTicketsArgs } from "./modules/support";

export { InventoryClient } from "./modules/inventory";
export { PurchasingClient } from "./modules/purchasing";
export { DocumentsClient } from "./modules/documents";
export { PartnersClient } from "./modules/partners";
export { MediaClient } from "./modules/media";

export { UsersClient } from "./modules/users";
export type {
  ListUsersArgs as UsersListArgs,
  CreateUserArgs as UsersCreateArgs,
  UpdateUserArgs as UsersUpdateArgs,
  ChangePasswordArgs as UsersChangePasswordArgs,
} from "./modules/users";

// Envelope types — re-exported from `@hotel-erp/domain-types` for
// convenience so consumers don't need a second import.
export type {
  ApiResponse,
  ApiErrorItem,
  ApiErrorResponse,
  ApiMeta,
  PaginatedResult,
  UUID,
  ISODateString,
} from "@hotel-erp/domain-types";
