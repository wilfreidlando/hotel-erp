/**
 * Module 7 — Subscription : lecture seule côté établissement.
 *
 * SA-É1 (D-007, SA-2) — la souscription est rattachée au groupe ; sa
 * gestion (changement de plan, suspension, réactivation, résiliation)
 * est un geste du groupe, jamais de l'établissement (voir
 * `GroupClient.changePlan/suspendSubscription/reactivateSubscription/
 * cancelSubscription`). Ce client n'expose donc que la consultation :
 * le catalogue public et la souscription courante (résolue depuis
 * l'établissement actif vers son groupe, `SubscriptionController::show`).
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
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
}
