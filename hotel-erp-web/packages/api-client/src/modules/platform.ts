/**
 * Module 7 — SaaS Platform (super-admin) client.
 *
 * **Aligned with the backend PlanResource + SubscriptionResource.**
 *
 * Important separation: the **platform** namespace (/platform) is
 * reserved for the SaaS operator (plans, subscriptions, tenant groups,
 * SaaS billing). Operational modules (rooms, reservations, Group /
 * Brand / Establishment CRUD) live in the **backoffice** namespace
 * (/backoffice) and are not surfaced here.
 */
import { ApiError, HttpClient } from "../http-client";
import type {
  ApiResponse,
  CreateSaasPlanInput,
  ListPlatformGroupsArgs,
  ListPlatformSubscriptionsArgs,
  PaginatedResult,
  PlatformGroup,
  SaasPlan,
  SaasSubscription,
} from "@hotel-erp/domain-types";

export class PlatformClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Plans ------------------------------------------------------------

  public async listPlans(): Promise<PaginatedResult<SaasPlan>> {
    return this.http.fetchJson<PaginatedResult<SaasPlan>>("/subscription/plans");
  }

  public async getPlan(id: string): Promise<ApiResponse<SaasPlan>> {
    return this.http.fetchJson<ApiResponse<SaasPlan>>(`/subscription/plans/${id}`);
  }

  public async createPlan(input: CreateSaasPlanInput): Promise<ApiResponse<SaasPlan>> {
    return this.http.fetchJson<ApiResponse<SaasPlan>>("/subscription/plans", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async updatePlan(id: string, input: Partial<CreateSaasPlanInput>): Promise<ApiResponse<SaasPlan>> {
    return this.http.fetchJson<ApiResponse<SaasPlan>>(`/subscription/plans/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }

  public async deletePlan(id: string): Promise<void> {
    await this.http.fetchJson<null>(`/subscription/plans/${id}`, { method: "DELETE" });
  }

  // ---- Tenant-side subscription actions ----

  public async getCurrentSubscription(): Promise<ApiResponse<SaasSubscription | null>> {
    return this.http.fetchJson<ApiResponse<SaasSubscription | null>>("/subscription");
  }

  public async subscribe(planId: string): Promise<ApiResponse<SaasSubscription>> {
    return this.http.fetchJson<ApiResponse<SaasSubscription>>("/subscription", {
      method: "POST",
      body: JSON.stringify({ plan_id: planId }),
    });
  }

  public async changePlan(planId: string): Promise<ApiResponse<SaasSubscription>> {
    return this.http.fetchJson<ApiResponse<SaasSubscription>>("/subscription/change-plan", {
      method: "POST",
      body: JSON.stringify({ plan_id: planId }),
    });
  }

  public async suspendSubscription(): Promise<ApiResponse<SaasSubscription>> {
    return this.http.fetchJson<ApiResponse<SaasSubscription>>("/subscription/suspend", { method: "POST" });
  }

  public async reactivateSubscription(): Promise<ApiResponse<SaasSubscription>> {
    return this.http.fetchJson<ApiResponse<SaasSubscription>>("/subscription/reactivate", { method: "POST" });
  }

  public async cancelSubscription(): Promise<ApiResponse<SaasSubscription>> {
    return this.http.fetchJson<ApiResponse<SaasSubscription>>("/subscription/cancel", { method: "POST" });
  }

  // ---- Platform-admin subscriptions listing (placeholder) ----
  // Backend doesn't expose a cross-tenant list yet. The frontend will
  // switch to the real endpoint as soon as it's added.
  public async listSubscriptions(_args?: ListPlatformSubscriptionsArgs): Promise<PaginatedResult<SaasSubscription>> {
    return { data: [], items: [], nextCursor: null, meta: { request_id: "" } };
  }

  // ---- Groups (placeholder) ----
  // Backend doesn't expose /platform/groups yet — once available,
  // wire it here and render the KPI dashboard from it.
  public async listGroups(_args?: ListPlatformGroupsArgs): Promise<PaginatedResult<PlatformGroup>> {
    return { data: [], items: [], nextCursor: null, meta: { request_id: "" } };
  }
}

export { ApiError };
