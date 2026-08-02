/**
 * Module 27 (Reputation) — Satisfaction survey.
 *
 * Sprint F3-T5 — exposed via {@see SurveysClient}. The survey is
 * triggered automatically by the backend listener
 * `NotifyOnCheckOutCompleted` after every successful check-out.
 *
 * The survey is *public* (no auth required): the guest receives an
 * email/SMS with a non-devinable token in the URL and can submit
 * their rating without logging in.
 */

import type { ISODateString, UUID } from "./common";

export interface Survey {
  /** Public survey shell returned to the guest (no PII). */
  token: string;
  reservation_id: UUID;
  establishment_name: string;
  check_out_date: ISODateString;
  expires_at: ISODateString;
  /** Whether the survey has already been submitted. */
  submitted: boolean;
}

export interface SubmitSurveyInput {
  /** NPS-style score, 1-10. */
  score: number;
  /** Free-text feedback, max 2000 chars. */
  comment?: string;
  /** Anonymous flag (default true — no PII collected). */
  anonymous?: boolean;
}

export interface SurveyResponse {
  id: UUID;
  reservation_id: UUID;
  score: number;
  comment?: string | null;
  anonymous: boolean;
  submitted_at: ISODateString;
  /** Computed NPS category — Promoter/Passive/Detractor. */
  category: "PROMOTER" | "PASSIVE" | "DETRACTOR";
}