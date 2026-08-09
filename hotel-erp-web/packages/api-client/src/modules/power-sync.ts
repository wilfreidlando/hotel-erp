/**
 * PowerSync — issues the short-lived JWT that the offline-first web
 * app uses to authenticate against the PowerSync service.
 */

import type { HttpClient } from "../http-client";
import type { ApiResponse } from "@hotel-erp/domain-types";

export interface PowerSyncCredentialsResponse {
  token: string;
  expires_at: string;
  powersync_url: string;
}

export class PowerSyncClient {
  public constructor(private readonly http: HttpClient) {}

  public async issueCredentials(): Promise<ApiResponse<PowerSyncCredentialsResponse>> {
    return this.http.fetchJson<ApiResponse<PowerSyncCredentialsResponse>>(`/establishment/sync/token`, {
      method: "POST",
    });
  }
}
