/**
 * Hotel ERP client facade.
 *
 * One `HotelErpClient` per session, constructed via
 * `createApiClient({ session })` from `@hotel-erp/auth`.
 *
 * Aggregates every module client (`auth`, `rooms`, `establishments`,
 * `reservations`, `checkIn`, …) so the rest of the app only ever
 * imports the facade and a typed interface.
 */

import { ApiError, HttpClient, type HttpClientOptions } from "./http-client";
import { AuthClient } from "./modules/auth";
import { AuditClient } from "./modules/audit";
import { EstablishmentsClient } from "./modules/establishments";
import { GroupClient } from "./modules/group";
import { RoomsClient } from "./modules/rooms";
import { RoomCategoriesClient } from "./modules/room-categories";
import { ConfigurationClient } from "./modules/configuration";
import { HousekeepingClient } from "./modules/housekeeping";
import { IntegrationsClient } from "./modules/integrations";
import { SubscriptionClient } from "./modules/subscription";
import { MaintenanceClient } from "./modules/maintenance";
import { PowerSyncClient } from "./modules/power-sync";
import { ReservationsClient } from "./modules/reservations";
import { CheckInClient } from "./modules/check-in";
import { RatePlansClient } from "./modules/rate-plans";
import { BillingClient } from "./modules/billing";
import { PosClient } from "./modules/pos";
import { ServicesClient } from "./modules/services";
import { PlatformClient } from "./modules/platform";
import { WhatsAppClient } from "./modules/whatsapp";
import { UsersClient } from "./modules/users";
import { VendorClient } from "./modules/vendor";
import { SupportClient } from "./modules/support";
import { InventoryClient } from "./modules/inventory";
import { PurchasingClient } from "./modules/purchasing";
import { DocumentsClient } from "./modules/documents";
import { PartnersClient } from "./modules/partners";
import { NotificationsClient } from "./modules/notifications";
import { GroupNotificationsClient } from "./modules/group-notifications";
import { GuestPreferenceAndLoyaltyClient } from "./modules/guest-preferences-loyalty";
import { GuestClient } from "./modules/guests";
import { StructureClient } from "./modules/structure";
import { AccountingClient } from "./modules/accounting";
import { ReputationComplaintBiClient } from "./modules/reputation-complaint-bi";
import { FoliosClient } from "./modules/folios";
import { SurveysClient } from "./modules/surveys";
import { WorkflowExecutionsClient } from "./modules/workflow-executions";
import { MediaClient } from "./modules/media";

export { ApiError, HttpClient } from "./http-client";

export class HotelErpClient {
  public readonly http: HttpClient;

  // Module clients
  public readonly auth: AuthClient;
  public readonly audit: AuditClient;
  public readonly establishments: EstablishmentsClient;
  public readonly group: GroupClient;
  public readonly rooms: RoomsClient;
  public readonly roomCategories: RoomCategoriesClient;
  public readonly configuration: ConfigurationClient;
  public readonly integrations: IntegrationsClient;
  public readonly subscription: SubscriptionClient;
  public readonly maintenance: MaintenanceClient;
  public readonly housekeeping: HousekeepingClient;
  public readonly whatsapp: WhatsAppClient;
  public readonly powerSync: PowerSyncClient;
  public readonly ratePlans: RatePlansClient;
  public readonly billing: BillingClient;
  public readonly pos: PosClient;
  public readonly services: ServicesClient;
  public readonly platform: PlatformClient;
  public readonly users: UsersClient;
  public readonly vendor: VendorClient;
  public readonly support: SupportClient;
  public readonly inventory: InventoryClient;
  public readonly purchasing: PurchasingClient;
  public readonly documents: DocumentsClient;
  public readonly partners: PartnersClient;
  public readonly media: MediaClient;

  // Operational pivot
  public readonly reservations: ReservationsClient;
  public readonly checkIn: CheckInClient;
  public readonly notifications: NotificationsClient;
  public readonly groupNotifications: GroupNotificationsClient;
  public readonly guestPreferencesLoyalty: GuestPreferenceAndLoyaltyClient;
  public readonly guests: GuestClient;
  public readonly structure: StructureClient;
  public readonly accounting: AccountingClient;
  public readonly reputationComplaintBi: ReputationComplaintBiClient;
  public readonly folios: FoliosClient;
  public readonly surveys: SurveysClient;
  public readonly workflowExecutions: WorkflowExecutionsClient;

  public constructor(opts: HttpClientOptions = {}) {
    this.http = new HttpClient(opts);
    this.auth = new AuthClient(this.http);
    this.audit = new AuditClient(this.http);
    this.establishments = new EstablishmentsClient(this.http);
    this.group = new GroupClient(this.http);
    this.rooms = new RoomsClient(this.http);
    this.roomCategories = new RoomCategoriesClient(this.http);
    this.configuration = new ConfigurationClient(this.http);
    this.integrations = new IntegrationsClient(this.http);
    this.subscription = new SubscriptionClient(this.http);
    this.maintenance = new MaintenanceClient(this.http);
    this.housekeeping = new HousekeepingClient(this.http);
    this.whatsapp = new WhatsAppClient(this.http);
    this.powerSync = new PowerSyncClient(this.http);
    this.ratePlans = new RatePlansClient(this.http);
    this.billing = new BillingClient(this.http);
    this.pos = new PosClient(this.http);
    this.services = new ServicesClient(this.http);
    this.platform = new PlatformClient(this.http);
    this.users = new UsersClient(this.http);
    this.vendor = new VendorClient(this.http);
    this.support = new SupportClient(this.http);
    this.inventory = new InventoryClient(this.http);
    this.purchasing = new PurchasingClient(this.http);
    this.documents = new DocumentsClient(this.http);
    this.partners = new PartnersClient(this.http);
    this.media = new MediaClient(this.http);
    this.reservations = new ReservationsClient(this.http);
    this.checkIn = new CheckInClient(this.http);
    this.notifications = new NotificationsClient(this.http);
    this.groupNotifications = new GroupNotificationsClient(this.http);
    this.guestPreferencesLoyalty = new GuestPreferenceAndLoyaltyClient(this.http);
    this.guests = new GuestClient(this.http);
    this.structure = new StructureClient(this.http);
    this.accounting = new AccountingClient(this.http);
    this.reputationComplaintBi = new ReputationComplaintBiClient(this.http);
    this.folios = new FoliosClient(this.http);
    this.surveys = new SurveysClient(this.http);
    this.workflowExecutions = new WorkflowExecutionsClient(this.http);
  }

  /** Shortcut: rotate the bearer token. */
  public setToken(token: string | null): void {
    this.http.setToken(token);
  }

  /** Shortcut: switch active locale. */
  public setLocale(locale: string): void {
    this.http.setLocale(locale);
  }

  /** Shortcut: bind to a specific tenant (X-Establishment-Id header). */
  public setEstablishment(establishmentId: string | null): void {
    this.http.setHeader("X-Establishment-Id", establishmentId);
  }

  /**
   * Shortcut: bind to a specific group (X-Group-Id header).
   *
   * Cf. `HttpClient.setGroup()`. Les deux en-têtes peuvent coexister
   * sur une même requête — utile pour les rôles qui combinent
   * périmètre groupe + établissement (cf. ADR-0031 §3.2).
   */
  public setGroup(groupId: string | null): void {
    this.http.setGroup(groupId);
  }

  /**
   * Register the 401-refresh hook. Called by the session layer when
   * a token is about to expire or a 401 just happened.
   */
  public setOnUnauthorized(fn: () => Promise<string | null>): void {
    this.http.setOnUnauthorized(fn);
  }
}
