/**
 * Module 4 (Platform) — Vendor staff management client.
 *
 * Mirrors `hotel-erp-api/app/Http/Controllers/Api/V1/Platform/PlatformTeamController.php`.
 *
 * Endpoints (gated by `auth:sanctum` + `require.permission:platform.team.*` —
 * Chantier 26, l'ancien middleware `vendor:super_admin` est mort et supprimé) :
 *   GET    /platform/team
 *   POST   /platform/team
 *   PATCH  /platform/team/{id}
 *   DELETE /platform/team/{id}
 */

import type { HttpClient } from "../http-client";
import type { ApiResponse, PaginatedResult, UUID } from "@hotel-erp/domain-types";

/** Chantier 26 : alignées sur les vraies valeurs de l'enum PHP
 * `VendorRole` — `sales`/`support`/`finance`/`engineering`
 * n'existaient dans aucun cas réel côté backend (422 systématique
 * sur tout changement de rôle vers l'une de ces valeurs). */
export type VendorRoleValue =
  | "super_admin"
  | "commercial_editor"
  | "support_platform"
  | "finance_editor"
  | "engineering_platform";

/** SA-É13 : rôle plateforme réel rattaché (RBAC, `user_roles`) —
 * catalogue ou personnalisé. */
export interface PlatformStaffRole {
  id: UUID;
  slug: string;
  name: string;
  is_custom: boolean;
}

export interface VendorStaffMember {
  id: UUID;
  email: string;
  name: string;
  locale: string;
  /** SA-É13 : `null` pour un membre détenant un rôle personnalisé
   * (colonne legacy, ADR-0037 §3.1) — voir `platform_role`. */
  vendor_role: VendorRoleValue | null;
  vendor_role_label: string | null;
  platform_role: PlatformStaffRole | null;
  mfa_enabled: boolean;
  last_login_at: string | null;
  last_login_ip: string | null;
  email_verified_at: string | null;
  created_at: string | null;
}

/** SA-É13 : soit un rôle catalogue (`vendor_role`), soit un rôle
 * personnalisé plateforme (`role_id`) — jamais les deux. */
export type InviteVendorStaffArgs = {
  email: string;
  name: string;
  password: string;
  locale?: string | null;
} & ({ vendor_role: VendorRoleValue; role_id?: never } | { vendor_role?: never; role_id: UUID });

export type UpdateVendorStaffArgs = {
  name?: string;
  locale?: string;
} & ({ vendor_role: VendorRoleValue; role_id?: never } | { vendor_role?: never; role_id: UUID });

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
