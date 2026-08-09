/**
 * Module 25 / 26 — Preferences & Loyalty client (Sprint C5).
 *
 * Mirrors `app/Domain/Guest/Models/{GuestPreference,LoyaltyPoint}.php`
 * on the backend. Used by the guest detail screen in the back-office
 * (preferences list + loyalty profile + redeem).
 */
import type { HttpClient } from "../http-client";
import type { ApiResponse } from "@hotel-erp/domain-types";

export type PreferenceOrigin = "DECLARED" | "OBSERVED" | "INFERRED";

export interface GuestPreferenceDTO {
  id: string;
  guest_id: string;
  establishment_id: string;
  category: string;
  key: string;
  value: string;
  origin: PreferenceOrigin;
  confidence_score: number;
  recorded_by_user_id: string | null;
}

export interface LoyaltyTierDTO {
  code: "BRONZE" | "SILVER" | "GOLD" | "PLATINUM" | "DIAMOND";
  min_points: number;
}

export interface LoyaltyProfileDTO {
  guest_id: string;
  points_balance: number;
  tier: LoyaltyTierDTO["code"];
  program: null | {
    id: string;
    name: string;
    points_per_euro: number;
    thresholds: Record<LoyaltyTierDTO["code"], number>;
    benefits: Record<string, unknown> | null;
  };
}

export class GuestPreferenceAndLoyaltyClient {
  public constructor(private readonly http: HttpClient) {}

  // ─── Preferences ─────────────────────────────────────────────────────

  public async listPreferences(guestId: string): Promise<ApiResponse<GuestPreferenceDTO[]>> {
    return this.http.fetchJson<ApiResponse<GuestPreferenceDTO[]>>(
      `/establishment/guests/${guestId}/preferences`,
    );
  }

  public async upsertPreference(
    guestId: string,
    input: { category: string; key: string; value: string; origin?: PreferenceOrigin },
  ): Promise<ApiResponse<GuestPreferenceDTO>> {
    return this.http.fetchJson<ApiResponse<GuestPreferenceDTO>>(
      `/establishment/guests/${guestId}/preferences`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async deletePreference(
    guestId: string,
    key: string,
  ): Promise<{ data: { deleted: number } }> {
    return this.http.fetchJson<{ data: { deleted: number } }>(
      `/establishment/guests/${guestId}/preferences/${encodeURIComponent(key)}`,
      { method: "DELETE" },
    );
  }

  // ─── Loyalty ─────────────────────────────────────────────────────────

  public async loyaltyProfile(guestId: string): Promise<ApiResponse<LoyaltyProfileDTO>> {
    return this.http.fetchJson<ApiResponse<LoyaltyProfileDTO>>(`/establishment/guests/${guestId}/loyalty`);
  }

  public async redeem(input: {
    guest_id: string;
    points: number;
    reason: string;
  }): Promise<ApiResponse<{ id: string; points_delta: number }>> {
    return this.http.fetchJson<ApiResponse<{ id: string; points_delta: number }>>(
      "/establishment/loyalty/redeem",
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async tiers(): Promise<ApiResponse<null | {
    id: string;
    name: string;
    points_per_euro: number;
    tiers: LoyaltyTierDTO[];
    benefits: Record<string, unknown> | null;
  }>> {
    return this.http.fetchJson<ApiResponse<null | {
      id: string;
      name: string;
      points_per_euro: number;
      tiers: LoyaltyTierDTO[];
      benefits: Record<string, unknown> | null;
    }>>("/establishment/loyalty/tiers");
  }
}