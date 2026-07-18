/**
 * Module 4 (Platform) — Vendor staff management client.
 *
 * Mirrors `hotel-erp-api/app/Http/Controllers/Api/V1/Platform/PlatformTeamController.php`
 * and the `vendor:super_admin` middleware.
 *
 * Endpoints (all gated by `auth:sanctum` + `vendor:super_admin`):
 *   GET    /platform/team
 *   POST   /platform/team
 *   PATCH  /platform/team/{id}
 *   DELETE /platform/team/{id}
 */

import type { HttpClient } from "../http-client";
import type { ApiResponse, PaginatedResult, UUID } from "@hotel-erp/domain-types";

export type VendorRoleValue =
  | "super_admin"
  | "sales"
  | "support"
  | "finance"
  | "engineering";

export interface VendorStaffMember {
  id: UUID;
  email: string;
  name: string;
  locale: string;
  vendor_role: VendorRoleValue;
  vendor_role_label: string | null;
  mfa_enabled: boolean;
  last_login_at: string | null;
  last_login_ip: string | null;
  email_verified_at: string | null;
  created_at: string | null;
}

export interface InviteVendorStaffArgs {
  email: string;
  name: string;
  vendor_role: VendorRoleValue;
  password: string;
  locale?: string | null;
}

export interface UpdateVendorStaffArgs {
  vendor_role: VendorRoleValue;
  name?: string;
  locale?: string;
}

export class VendorClient {
  public constructor(private readonly http: HttpClient) {}

  public async list(): Promise<PaginatedResult<VendorStaffMember>> {
    return this.http.fetchJson<PaginatedResult<VendorStaffMember>>(
      "/platform/team",
    );
  }

  public async invite(
    args: InviteVendorStaffArgs,
  ): Promise<ApiResponse<VendorStaffMember>> {
    return this.http.fetchJson<ApiResponse<VendorStaffMember>>(
      "/platform/team",
      { method: "POST", body: JSON.stringify(args) },
    );
  }

  public async update(
    id: UUID,
    args: UpdateVendorStaffArgs,
  ): Promise<ApiResponse<VendorStaffMember>> {
    return this.http.fetchJson<ApiResponse<VendorStaffMember>>(
      `/platform/team/${id}`,
      { method: "PATCH", body: JSON.stringify(args) },
    );
  }

  public async revoke(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/platform/team/${id}`, {
      method: "DELETE",
    });
  }
}
