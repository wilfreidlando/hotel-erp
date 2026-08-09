/**
 * Module 8 — Tarification client.
 *
 * Mirrors `hotel-erp-api/routes/api.php` lines 292-307:
 *   /rate-plans
 *   /configuration/rate-periods
 *   /configuration/taxes
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  CreateDailyRateInput,
  CreatePromoCodeInput,
  CreateRatePeriodInput,
  CreateRatePlanInput,
  CreateTaxInput,
  CreateYieldRuleInput,
  DailyRate,
  ListPromoCodesArgs,
  ListRatePeriodsArgs,
  ListRatePlansArgs,
  ListTaxesArgs,
  ListYieldRulesArgs,
  PaginatedResult,
  PromoCode,
  RatePeriod,
  RatePlan,
  SetBulkDailyRatesInput,
  Tax,
  UpdatePromoCodeInput,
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
  public async setBulkDailyRates(
    ratePlanId: UUID,
    payload: SetBulkDailyRatesInput,
  ): Promise<ApiResponse<DailyRate[]>> {
    return this.http.fetchJson<ApiResponse<DailyRate[]>>(
      `/establishment/rate-plans/${ratePlanId}/daily-rates/bulk`,
      { method: "POST", body: JSON.stringify(payload) },
    );
  }
  public async calculate(
    ratePlanId: UUID,
    request: { check_in_date: string; check_out_date: string; room_category_id: UUID; adults: number; children?: number },
  ): Promise<ApiResponse<unknown>> {
    return this.http.fetchJson<ApiResponse<unknown>>(
      `/establishment/rate-plans/${ratePlanId}/calculate`,
      { method: "POST", body: JSON.stringify(request) },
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

  // ---- Promo codes ------------------------------------------------------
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
  public async updatePromoCode(id: UUID, input: UpdatePromoCodeInput): Promise<ApiResponse<PromoCode>> {
    return this.http.fetchJson<ApiResponse<PromoCode>>(`/establishment/configuration/promo-codes/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deletePromoCode(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/configuration/promo-codes/${id}`, { method: "DELETE" });
  }

  // ---- Yield rules ------------------------------------------------------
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
  public async updateYieldRule(id: UUID, input: Partial<CreateYieldRuleInput>): Promise<ApiResponse<YieldRule>> {
    return this.http.fetchJson<ApiResponse<YieldRule>>(`/establishment/configuration/yield-rules/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteYieldRule(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/configuration/yield-rules/${id}`, { method: "DELETE" });
  }
}
