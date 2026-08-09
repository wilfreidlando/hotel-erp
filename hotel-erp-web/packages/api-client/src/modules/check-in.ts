/**
 * Module 14 — Check-in / Check-out client.
 *
 * HOTFIX-CHECKLIST Sprint HF1bis CK-T8:
 *   The previous version of this file targeted fictional endpoints
 *   (`/establishment/check-ins`, `/establishment/check-outs`, `/shifts/*`) that don't exist on the
 *   backend. This rewrite points at the real endpoints:
 *
 *     - check-in  → POST /reservations/{id}/check-in
 *     - check-out → POST /reservations/{id}/check-out
 *     - cash session → /pos/cash-session/* and /billing/cash-sessions/*
 *                     (the two endpoints exposed in routes/api.php)
 *
 *   The `Shift` / `MainCourante` / `Handover` API surface is parked
 *   (DCD Module 14 lists it as future work, no backend endpoints yet).
 *   Their methods are kept as `@deprecated` placeholders so consumers
 *   see a clear runtime error instead of a silent 404.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  UUID,
} from "@hotel-erp/domain-types";

export interface PerformCheckInInput {
  reservation_id: UUID;
  room_id: UUID;
  expected_check_out_time?: string;
  idempotency_key?: string;
  notes?: string;
}

export interface PerformCheckOutInput {
  reservation_id: UUID;
  actual_check_out_time?: string;
  idempotency_key?: string;
  notes?: string;
  force?: boolean;
}

/**
 * @deprecated Reserved type kept for back-compat. The Shift / Main-Courante
 * lifecycle is parked for Sprint M2 — these types are referenced by
 * existing pages and need a stable surface until they are migrated.
 */
export type ListCheckInsArgs = Record<string, never>;

/**
 * @deprecated Reserved type kept for back-compat. See {@link ListCheckInsArgs}.
 */
export type ListShiftsArgs = Record<string, never>;

export interface CheckInResponse {
  id: UUID;
  status: string;
  folio_id?: UUID | null;
  room_id?: UUID | null;
}

export interface CheckOutResponse {
  id: UUID;
  status: string;
}

export interface CashSessionDto {
  id: UUID;
  establishment_id: UUID;
  opened_by_user_id: UUID;
  opened_at: string;
  opening_float: string;
  closing_theoretical?: string | null;
  closing_actual?: string | null;
  discrepancy?: string | null;
  status: "open" | "closed";
  closed_by_user_id?: UUID | null;
  closed_at?: string | null;
  notes?: string | null;
}

export interface OpenCashSessionInput {
  establishment_id: UUID;
  opening_float: string;
  notes?: string;
}

export interface CloseCashSessionInput {
  closing_actual: string;
  notes?: string;
}

export class CheckInClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Check-in / check-out (real endpoints) -----------------------------

  public async performCheckIn(input: PerformCheckInInput): Promise<ApiResponse<CheckInResponse>> {
    return this.http.fetchJson<ApiResponse<CheckInResponse>>(
      `/reservations/${input.reservation_id}/check-in`,
      {
        method: "POST",
        body: JSON.stringify({
          room_id: input.room_id,
          expected_check_out_time: input.expected_check_out_time,
          idempotency_key: input.idempotency_key,
          notes: input.notes,
        }),
      },
    );
  }

  public async performCheckOut(input: PerformCheckOutInput): Promise<ApiResponse<CheckOutResponse>> {
    return this.http.fetchJson<ApiResponse<CheckOutResponse>>(
      `/reservations/${input.reservation_id}/check-out`,
      {
        method: "POST",
        body: JSON.stringify({
          actual_check_out_time: input.actual_check_out_time,
          idempotency_key: input.idempotency_key,
          notes: input.notes,
          force: input.force,
        }),
      },
    );
  }

  // ---- Cash session (real endpoints) -------------------------------------

  public async getCurrentCashSession(): Promise<ApiResponse<CashSessionDto | null>> {
    return this.http.fetchJson<ApiResponse<CashSessionDto | null>>(`/establishment/pos/cash-session/current`);
  }

  public async openCashSession(input: OpenCashSessionInput): Promise<ApiResponse<CashSessionDto>> {
    return this.http.fetchJson<ApiResponse<CashSessionDto>>(`/establishment/pos/cash-session/open`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async closeCashSession(
    id: UUID,
    input: CloseCashSessionInput,
  ): Promise<ApiResponse<CashSessionDto>> {
    return this.http.fetchJson<ApiResponse<CashSessionDto>>(`/establishment/pos/cash-session/${id}/close`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  // ---- Deprecated placeholders (no backend yet) ---------------------------
  //
  // Sprint M2 will implement Shift + Main Courante + ADR-0013 handover.

  /** @deprecated No backend endpoint yet (Sprint M2). */
  public listCheckIns(): never {
    throw new Error(
      "listCheckIns() is not implemented yet — backend has no /check-ins endpoint. " +
        "Sprint M2 will introduce Shift + Main Courante tracking (DCD Module 14).",
    );
  }

  /** @deprecated No backend endpoint yet (Sprint M2). */
  public getCheckIn(): never {
    throw new Error("getCheckIn() is not implemented yet (Sprint M2).");
  }

  /** @deprecated No backend endpoint yet (Sprint M2). */
  public listCheckOuts(): never {
    throw new Error("listCheckOuts() is not implemented yet (Sprint M2).");
  }

  /** @deprecated No backend endpoint yet (Sprint M2). */
  public getCheckOut(): never {
    throw new Error("getCheckOut() is not implemented yet (Sprint M2).");
  }

  /** @deprecated Use openCashSession / getCurrentCashSession. */
  public openShift(): never {
    throw new Error(
      "openShift() is deprecated — use openCashSession(input). " +
        "The Shift lifecycle (DCD Module 14, ADR-0013) is not implemented yet.",
    );
  }

  /** @deprecated Use getCurrentCashSession. */
  public listShifts(): never {
    throw new Error("listShifts() is deprecated — Sprint M2 will introduce Shift tracking.");
  }

  /** @deprecated Use getCurrentCashSession. */
  public getCurrentShift(): never {
    throw new Error("getCurrentShift() is deprecated — use getCurrentCashSession().");
  }

  /** @deprecated No backend endpoint yet (Sprint M2). */
  public getShift(): never {
    throw new Error("getShift() is not implemented yet (Sprint M2).");
  }

  /** @deprecated No backend endpoint yet (Sprint M2). */
  public handoverShift(): never {
    throw new Error("handoverShift() is not implemented yet (Sprint M2).");
  }

  /** @deprecated Use closeCashSession. */
  public closeShift(): never {
    throw new Error(
      "closeShift() is deprecated — use closeCashSession(id, input). " +
        "Sprint M2 will introduce the full Shift lifecycle.",
    );
  }

  /** @deprecated No backend endpoint yet (Sprint M2). */
  public recordMainCouranteEntry(): never {
    throw new Error("recordMainCouranteEntry() is not implemented yet (Sprint M2).");
  }

  /** @deprecated No backend endpoint yet (Sprint M2). */
  public listMainCourante(): never {
    throw new Error("listMainCourante() is not implemented yet (Sprint M2).");
  }
}