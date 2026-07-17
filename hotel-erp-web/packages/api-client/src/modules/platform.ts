/**
 * Module 7 — SaaS Platform (super-admin) client.
 *
 * Endpoints:
 *   /api/v1/subscription/*   — per-establishment plan catalog + lifecycle
 *   /api/v1/platform/*       — cross-tenant SaaS console (admin only)
 *
 * `listSubscriptions` and `listGroups` here point at the cross-tenant
 * `/platform/*` routes — NOT the operational `Subscription` lifecycle
 * endpoints (which are exposed via `subscribe` / `changePlan` etc.).
 */
import { ApiError, HttpClient } from "../http-client";
import type {
  ApiResponse,
  CreateSaasPlanInput,
  ListPlatformGroupsArgs,
  ListPlatformSubscriptionsArgs,
  ListPlatformTenantsArgs,
  PaginatedResult,
  PlatformKpis,
  PlatformTenant,
  SaasPlan,
  SaasSubscription,
  UUID,
} from "@hotel-erp/domain-types";

export class PlatformClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Plans (per-establishment catalog, platform-admin managed) ----

  public async listPlans(): Promise<PaginatedResult<SaasPlan>> {
    return this.http.fetchJson<PaginatedResult<SaasPlan>>("/subscription/plans");
  }

  public async getPlan(id: UUID): Promise<ApiResponse<SaasPlan>> {
    return this.http.fetchJson<ApiResponse<SaasPlan>>(`/subscription/plans/${id}`);
  }

  public async createPlan(input: CreateSaasPlanInput): Promise<ApiResponse<SaasPlan>> {
    return this.http.fetchJson<ApiResponse<SaasPlan>>("/subscription/plans", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async updatePlan(
    id: UUID,
    input: Partial<CreateSaasPlanInput>,
  ): Promise<ApiResponse<SaasPlan>> {
    return this.http.fetchJson<ApiResponse<SaasPlan>>(
      `/subscription/plans/${id}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }

  public async deletePlan(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/subscription/plans/${id}`, {
      method: "DELETE",
    });
  }

  // ---- Per-establishment subscription lifecycle ----

  public async getCurrentSubscription(): Promise<ApiResponse<SaasSubscription | null>> {
    return this.http.fetchJson<ApiResponse<SaasSubscription | null>>(
      "/subscription",
    );
  }

  public async subscribe(planId: UUID): Promise<ApiResponse<SaasSubscription>> {
    return this.http.fetchJson<ApiResponse<SaasSubscription>>(
      "/subscription",
      { method: "POST", body: JSON.stringify({ plan_id: planId }) },
    );
  }

  public async changePlan(planId: UUID): Promise<ApiResponse<SaasSubscription>> {
    return this.http.fetchJson<ApiResponse<SaasSubscription>>(
      "/subscription/change-plan",
      { method: "POST", body: JSON.stringify({ plan_id: planId }) },
    );
  }

  public async suspendSubscription(): Promise<ApiResponse<SaasSubscription>> {
    return this.http.fetchJson<ApiResponse<SaasSubscription>>(
      "/subscription/suspend",
      { method: "POST" },
    );
  }

  public async reactivateSubscription(): Promise<ApiResponse<SaasSubscription>> {
    return this.http.fetchJson<ApiResponse<SaasSubscription>>(
      "/subscription/reactivate",
      { method: "POST" },
    );
  }

  public async cancelSubscription(): Promise<ApiResponse<SaasSubscription>> {
    return this.http.fetchJson<ApiResponse<SaasSubscription>>(
      "/subscription/cancel",
      { method: "POST" },
    );
  }

  // ---- Platform console (cross-tenant) ----------------------------

  public async getKpis(): Promise<ApiResponse<PlatformKpis>> {
    return this.http.fetchJson<ApiResponse<PlatformKpis>>("/platform/kpis");
  }

  public async listTenants(
    args?: ListPlatformTenantsArgs,
  ): Promise<PaginatedResult<PlatformTenant>> {
    return this.http.fetchJson<PaginatedResult<PlatformTenant>>(
      "/platform/tenants",
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }

  public async listGroups(
    args?: ListPlatformGroupsArgs,
  ): Promise<PaginatedResult<Record<string, unknown>>> {
    return this.http.fetchJson<PaginatedResult<Record<string, unknown>>>(
      "/platform/groups",
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }

  public async listSubscriptions(
    args?: ListPlatformSubscriptionsArgs,
  ): Promise<PaginatedResult<SaasSubscription>> {
    return this.http.fetchJson<PaginatedResult<SaasSubscription>>(
      "/platform/subscriptions",
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }

  // ---- Cross-tenant subscription admin actions ---------------------
  // These are platform-admin only and operate on a specific
  // subscription id (NOT the current tenant's subscription).
  // The per-tenant `suspendSubscription`/`reactivateSubscription`
  // methods above use `/subscription/{suspend,reactivate}` and act
  // on the current establishment.

  public async adminSuspendSubscription(
    args: { id: UUID; reason?: string | null },
  ): Promise<ApiResponse<SaasSubscription>> {
    return this.http.fetchJson<ApiResponse<SaasSubscription>>(
      `/platform/subscriptions/${args.id}/suspend`,
      { method: "POST", body: JSON.stringify({ reason: args.reason ?? null }) },
    );
  }

  public async adminReactivateSubscription(
    args: { id: UUID },
  ): Promise<ApiResponse<SaasSubscription>> {
    return this.http.fetchJson<ApiResponse<SaasSubscription>>(
      `/platform/subscriptions/${args.id}/reactivate`,
      { method: "POST" },
    );
  }
}

export { ApiError };
