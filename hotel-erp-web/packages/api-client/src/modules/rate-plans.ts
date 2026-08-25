/**
 * Module 8 — Tarification client.
 *
 * Mirrors `hotel-erp-api/routes/api.establishment.php` :
 *   /establishment/rate-plans
 *   /establishment/configuration/rate-periods
 *   /establishment/configuration/taxes
 *   /establishment/configuration/promo-codes
 *   /establishment/configuration/yield-rules
 *   /establishment/configuration/floor-prices
 *
 * Chantier 28 — `Route::apiResource('promo-codes'/'yield-rules', ...)`
 * pointait vers des méthodes de contrôleur qui n'existent pas
 * (`index`/`store`/`show`/`update`, alors que les contrôleurs
 * n'ont que `list`/`create`/`destroy`, `get` pour PromoCode seul) —
 * confirmé par `route:list --json`, réenregistré explicitement côté
 * serveur. `updatePromoCode`/`updateYieldRule` retirés d'ici : aucune
 * route ni méthode de contrôleur ne les sert, aucun appelant front
 * ne les utilisait (confirmé par recherche exhaustive) — plutôt que
 * les laisser pointer vers un 404.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  CreateDailyRateInput,
  CreateFloorPriceInput,
  CreatePromoCodeInput,
  CreateRatePeriodInput,
  CreateRatePlanInput,
  CreateTaxInput,
  CreateYieldRuleInput,
  DailyRate,
  FloorPrice,
  ListFloorPricesArgs,
  ListPromoCodesArgs,
  ListRatePeriodsArgs,
  ListRatePlansArgs,
  ListTaxesArgs,
  ListYieldRulesArgs,
  PaginatedResult,
  PromoCode,
  RatePeriod,
  RatePlan,
  Tax,
  UpdateRatePeriodInput,
  UpdateRatePlanInput,
  UpdateTaxInput,
  UUID,
  YieldRule,
} from "@hotel-erp/domain-types";

export class RatePlansClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Rate plans -------------------------------------------------------
  public async list(args?: ListRatePlansArgs): Promise<PaginatedResult<RatePlan>> {
    return this.http.fetchJson<PaginatedResult<RatePlan>>("/establishment/rate-plans", {}, { params: args as Record<string, unknown> });
  }
  public async get(id: UUID): Promise<ApiResponse<RatePlan>> {
    return this.http.fetchJson<ApiResponse<RatePlan>>(`/establishment/rate-plans/${id}`);
  }
  public async create(input: CreateRatePlanInput): Promise<ApiResponse<RatePlan>> {
    return this.http.fetchJson<ApiResponse<RatePlan>>(`/establishment/rate-plans`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async update(id: UUID, input: UpdateRatePlanInput): Promise<ApiResponse<RatePlan>> {
    return this.http.fetchJson<ApiResponse<RatePlan>>(`/establishment/rate-plans/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async delete(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/rate-plans/${id}`, { method: "DELETE" });
  }
  /** M8-2/M8-20 (D-078) — refuse si les deux politiques ne sont pas rattachées. */
  public async publish(id: UUID): Promise<ApiResponse<RatePlan>> {
    return this.http.fetchJson<ApiResponse<RatePlan>>(`/establishment/rate-plans/${id}/publish`, { method: "POST" });
  }
  /** M8-20 (D-078) — retire le tarif de la vente sans le supprimer. */
  public async archive(id: UUID): Promise<ApiResponse<RatePlan>> {
    return this.http.fetchJson<ApiResponse<RatePlan>>(`/establishment/rate-plans/${id}/archive`, { method: "POST" });
  }
  /** Chantier 30 — seul chemin retour d'un tarif archivé (archivé → brouillon). */
  public async restore(id: UUID): Promise<ApiResponse<RatePlan>> {
    return this.http.fetchJson<ApiResponse<RatePlan>>(`/establishment/rate-plans/${id}/restore`, { method: "POST" });
  }
  public async attachRoomCategories(id: UUID, roomCategoryIds: UUID[]): Promise<ApiResponse<RatePlan>> {
    return this.http.fetchJson<ApiResponse<RatePlan>>(`/establishment/rate-plans/${id}/room-categories`, {
      method: "PUT",
      body: JSON.stringify({ room_category_ids: roomCategoryIds }),
    });
  }
  public async setDailyRate(ratePlanId: UUID, payload: CreateDailyRateInput): Promise<ApiResponse<DailyRate>> {
    return this.http.fetchJson<ApiResponse<DailyRate>>(
      `/establishment/rate-plans/${ratePlanId}/daily-rates`,
      { method: "POST", body: JSON.stringify(payload) },
    );
  }

  // ---- Rate periods (Configuration module) -------------------------------
  public async listRatePeriods(args?: ListRatePeriodsArgs): Promise<PaginatedResult<RatePeriod>> {
    return this.http.fetchJson<PaginatedResult<RatePeriod>>(
      "/establishment/configuration/rate-periods",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async createRatePeriod(input: CreateRatePeriodInput): Promise<ApiResponse<RatePeriod>> {
    return this.http.fetchJson<ApiResponse<RatePeriod>>(`/establishment/configuration/rate-periods`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateRatePeriod(id: UUID, input: UpdateRatePeriodInput): Promise<ApiResponse<RatePeriod>> {
    return this.http.fetchJson<ApiResponse<RatePeriod>>(`/establishment/configuration/rate-periods/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteRatePeriod(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/configuration/rate-periods/${id}`, { method: "DELETE" });
  }

  // ---- Taxes (Configuration module) -------------------------------------
  public async listTaxes(args?: ListTaxesArgs): Promise<PaginatedResult<Tax>> {
    return this.http.fetchJson<PaginatedResult<Tax>>(
      "/establishment/configuration/taxes",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async createTax(input: CreateTaxInput): Promise<ApiResponse<Tax>> {
    return this.http.fetchJson<ApiResponse<Tax>>(`/establishment/configuration/taxes`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateTax(id: UUID, input: UpdateTaxInput): Promise<ApiResponse<Tax>> {
    return this.http.fetchJson<ApiResponse<Tax>>(`/establishment/configuration/taxes/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteTax(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/configuration/taxes/${id}`, { method: "DELETE" });
  }

  // ---- Promo codes (M8-14/15) ---------------------------------------------
  public async listPromoCodes(args?: ListPromoCodesArgs): Promise<PaginatedResult<PromoCode>> {
    return this.http.fetchJson<PaginatedResult<PromoCode>>(
      "/establishment/configuration/promo-codes",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async getPromoCode(id: UUID): Promise<ApiResponse<PromoCode>> {
    return this.http.fetchJson<ApiResponse<PromoCode>>(`/establishment/configuration/promo-codes/${id}`);
  }
  public async createPromoCode(input: CreatePromoCodeInput): Promise<ApiResponse<PromoCode>> {
    return this.http.fetchJson<ApiResponse<PromoCode>>(`/establishment/configuration/promo-codes`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async deletePromoCode(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/configuration/promo-codes/${id}`, { method: "DELETE" });
  }

  // ---- Yield rules (M8-10/11) ----------------------------------------------
  public async listYieldRules(args?: ListYieldRulesArgs): Promise<PaginatedResult<YieldRule>> {
    return this.http.fetchJson<PaginatedResult<YieldRule>>(
      "/establishment/configuration/yield-rules",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async createYieldRule(input: CreateYieldRuleInput): Promise<ApiResponse<YieldRule>> {
    return this.http.fetchJson<ApiResponse<YieldRule>>(`/establishment/configuration/yield-rules`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async deleteYieldRule(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/configuration/yield-rules/${id}`, { method: "DELETE" });
  }

  // ---- Prix plancher (M8-5/D-077) ------------------------------------------
  public async listFloorPrices(args?: ListFloorPricesArgs): Promise<PaginatedResult<FloorPrice>> {
    return this.http.fetchJson<PaginatedResult<FloorPrice>>(
      "/establishment/configuration/floor-prices",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async createFloorPrice(input: CreateFloorPriceInput): Promise<ApiResponse<FloorPrice>> {
    return this.http.fetchJson<ApiResponse<FloorPrice>>(`/establishment/configuration/floor-prices`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async deleteFloorPrice(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/configuration/floor-prices/${id}`, { method: "DELETE" });
  }
}
