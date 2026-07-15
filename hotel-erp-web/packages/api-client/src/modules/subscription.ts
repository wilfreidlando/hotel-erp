/**
 * Module 7 — Subscription (plans, current subscription, lifecycle).
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  CancelSubscriptionInput,
  ChangePlanInput,
  CreateSubscriptionInput,
  CurrentSubscription,
  PaginatedResult,
  SubscriptionPlan,
} from "@hotel-erp/domain-types";

export class SubscriptionClient {
  public constructor(private readonly http: HttpClient) {}

  public async listPlans(): Promise<PaginatedResult<SubscriptionPlan>> {
    return this.http.fetchJson<PaginatedResult<SubscriptionPlan>>(`/subscription/plans`);
  }

  public async getCurrent(): Promise<ApiResponse<CurrentSubscription | null>> {
    return this.http.fetchJson<ApiResponse<CurrentSubscription | null>>(`/subscription`);
  }

  public async subscribe(input: CreateSubscriptionInput): Promise<ApiResponse<CurrentSubscription>> {
    return this.http.fetchJson<ApiResponse<CurrentSubscription>>(`/subscription/subscribe`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async changePlan(input: ChangePlanInput): Promise<ApiResponse<CurrentSubscription>> {
    return this.http.fetchJson<ApiResponse<CurrentSubscription>>(`/subscription/change-plan`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async cancel(input: CancelSubscriptionInput): Promise<ApiResponse<CurrentSubscription>> {
    return this.http.fetchJson<ApiResponse<CurrentSubscription>>(`/subscription/cancel`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
}
