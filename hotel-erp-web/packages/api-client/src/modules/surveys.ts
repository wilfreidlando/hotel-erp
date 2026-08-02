/**
 * Module 27 (Reputation / Satisfaction survey).
 *
 * Sprint F3-T5 — exposes the public survey endpoint (no auth) and the
 * operator-side survey listing. The survey is triggered after a
 * CheckOutCompleted event (backend M2-T8).
 *
 * Endpoints assumed:
 *   GET  /api/v1/surveys/{token}            (public, no auth, returns the survey shell)
 *   POST /api/v1/surveys/{token}            (public, submits the rating + comment)
 *   GET  /api/v1/surveys?reservation_id=X  (operator list)
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  Survey,
  SurveyResponse,
  SubmitSurveyInput,
  UUID,
} from "@hotel-erp/domain-types";

export class SurveysClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Public (no auth) --------------------------------------------------

  public async getPublicSurvey(token: string): Promise<ApiResponse<Survey>> {
    return this.http.fetchJson<ApiResponse<Survey>>(`/surveys/${token}`);
  }

  public async submitSurvey(
    token: string,
    input: SubmitSurveyInput,
  ): Promise<ApiResponse<SurveyResponse>> {
    return this.http.fetchJson<ApiResponse<SurveyResponse>>(`/surveys/${token}`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  // ---- Operator (auth) ---------------------------------------------------

  public async listResponses(args?: {
    reservation_id?: UUID;
    establishment_id?: UUID;
    page?: number;
    per_page?: number;
  }): Promise<ApiResponse<SurveyResponse[]>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<ApiResponse<SurveyResponse[]>>(`/surveys${qs}`);
  }
}