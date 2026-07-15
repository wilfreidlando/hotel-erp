/**
 * `HotelErpClient` — the single facade that aggregates every module
 * client. Built on top of a shared `HttpClient`.
 *
 * Usage:
 *
 *   const client = getApiClient();
 *   await client.rooms.list({ establishment_id: "..." });
 *   await client.maintenance.openTicket({ ... });
 *
 * Module clients can also be constructed and used independently — the
 * facade exists for ergonomics, not as a hard dependency.
 */

import { HttpClient, ApiError, type HttpClientOptions } from "./http-client";
import { AuthClient } from "./modules/auth";
import { EstablishmentsClient } from "./modules/establishments";
import { RoomsClient } from "./modules/rooms";
import { ConfigurationClient } from "./modules/configuration";
import { IntegrationsClient } from "./modules/integrations";
import { SubscriptionClient } from "./modules/subscription";
import { MaintenanceClient } from "./modules/maintenance";
import { PowerSyncClient } from "./modules/power-sync";
import { ReservationsClient } from "./modules/reservations";
import { CheckInClient } from "./modules/check-in";

export { ApiError, HttpClient } from "./http-client";

export class HotelErpClient {
  public readonly http: HttpClient;

  // Module clients
  public readonly auth: AuthClient;
  public readonly establishments: EstablishmentsClient;
  public readonly rooms: RoomsClient;
  public readonly configuration: ConfigurationClient;
  public readonly integrations: IntegrationsClient;
  public readonly subscription: SubscriptionClient;
  public readonly maintenance: MaintenanceClient;
  public readonly powerSync: PowerSyncClient;

  // Operational pivot — depends on Configuration + Tarification server-side.
  public readonly reservations: ReservationsClient;
  public readonly checkIn: CheckInClient;

  public constructor(opts: HttpClientOptions = {}) {
    this.http = new HttpClient(opts);
    this.auth = new AuthClient(this.http);
    this.establishments = new EstablishmentsClient(this.http);
    this.rooms = new RoomsClient(this.http);
    this.configuration = new ConfigurationClient(this.http);
    this.integrations = new IntegrationsClient(this.http);
    this.subscription = new SubscriptionClient(this.http);
    this.maintenance = new MaintenanceClient(this.http);
    this.powerSync = new PowerSyncClient(this.http);
    this.reservations = new ReservationsClient(this.http);
    this.checkIn = new CheckInClient(this.http);
  }

  /** Shortcut: rotate the bearer token. */
  public setToken(token: string | null): void {
    this.http.setToken(token);
  }

  /** Shortcut: switch active locale (drives `Accept-Language`). */
  public setLocale(locale: string): void {
    this.http.setLocale(locale);
  }

  /** Shortcut: bind to a specific tenant (Vol.3 §RLS — `X-Establishment-Id`). */
  public setEstablishment(establishmentId: string | null): void {
    this.http.setHeader("X-Establishment-Id", establishmentId);
  }
}
