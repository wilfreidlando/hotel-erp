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

  // ---- Plans — catalogue complet, gestion plateforme ----
  //
  // C-2 (audit du 11 août) : ces méthodes ciblaient `/subscription/
  // plans*`, la route PUBLIQUE — filtrée à `status=active AND
  // is_public=true` côté backend (PlanController::index). L'écran
  // d'admin plateforme ne pouvait donc jamais afficher un plan
  // archivé ou privé, quel que soit l'état réel de la base.
  // `/platform/plans*` (gardé par `platform.admin`, PlanController::
  // adminIndex pour la liste) renvoie le catalogue complet.

  public async listPlans(): Promise<PaginatedResult<SaasPlan>> {
    return this.http.fetchJson<PaginatedResult<SaasPlan>>("/platform/plans");
  }

  public async getPlan(id: UUID): Promise<ApiResponse<SaasPlan>> {
    return this.http.fetchJson<ApiResponse<SaasPlan>>(`/platform/plans/${id}`);
  }

  public async createPlan(input: CreateSaasPlanInput): Promise<ApiResponse<SaasPlan>> {
    return this.http.fetchJson<ApiResponse<SaasPlan>>("/platform/plans", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async updatePlan(
    id: UUID,
    input: Partial<CreateSaasPlanInput>,
  ): Promise<ApiResponse<SaasPlan>> {
    return this.http.fetchJson<ApiResponse<SaasPlan>>(
      `/platform/plans/${id}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }

  public async deletePlan(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/platform/plans/${id}`, {
      method: "DELETE",
    });
  }

  // Les méthodes « souscription du tenant courant » (getCurrentSubscription/
  // subscribe/changePlan/suspendSubscription/reactivateSubscription/
  // cancelSubscription ciblant `/subscription/*` sans id) ont été
  // retirées avec l'écran `/platform/subscriptions` (SA-É1, 11 août) —
  // un compte plateforme n'a pas de souscription à lui (SA-2). Pour
  // agir sur une souscription précise depuis la console, voir
  // `adminSuspendSubscription`/`adminReactivateSubscription` ci-dessous.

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

  // ---- File de validation des établissements (SA-10, SA-11) --------
  // Tout établissement au-delà du premier d'un groupe naît en
  // attente. La décision (valider/refuser) est réservée au Super
  // administrateur côté backend (`vendor:super_admin`).

  public async listPendingValidationEstablishments(): Promise<
    PaginatedResult<PlatformTenant>
  > {
    return this.http.fetchJson<PaginatedResult<PlatformTenant>>(
      "/platform/establishments/pending-validation",
    );
  }

  public async validateEstablishment(
    id: UUID,
  ): Promise<ApiResponse<PlatformTenant>> {
    return this.http.fetchJson<ApiResponse<PlatformTenant>>(
      `/platform/establishments/${id}/validate`,
      { method: "POST" },
    );
  }

  public async rejectEstablishment(
    args: { id: UUID; reason: string },
  ): Promise<ApiResponse<PlatformTenant>> {
    return this.http.fetchJson<ApiResponse<PlatformTenant>>(
      `/platform/establishments/${args.id}/reject`,
      { method: "POST", body: JSON.stringify({ reason: args.reason }) },
    );
  }
}

export { ApiError };
