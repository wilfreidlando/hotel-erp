/**
 * Module 14 — Check-in / Check-out client.
 *
 * Covers the operational pivot at the front desk. Every successful
 * check-in opens a Folio (X1). Every check-out closes it and emits
 * the satisfaction survey trigger (M27).
 *
 * Also exposes the Shift lifecycle (X2 — ADR-0013) since the front
 * desk operates per shift.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  CheckIn,
  CheckInWithReservation,
  CheckOut,
  CloseShiftInput,
  HandoverShiftInput,
  MainCouranteEntry,
  OpenShiftInput,
  PerformCheckInInput,
  PerformCheckOutInput,
  RecordMainCouranteEntryInput,
  Shift,
  UUID,
} from "@hotel-erp/domain-types";

export interface ListCheckInsArgs {
  establishment_id?: UUID;
  reservation_id?: UUID;
  performed_by_user_id?: UUID;
  from?: string;
  to?: string;
  page?: number;
  per_page?: number;
}

export interface ListShiftsArgs {
  establishment_id?: UUID;
  department_id?: UUID;
  status?: Shift["status"];
  opened_by_user_id?: UUID;
  page?: number;
  per_page?: number;
}

export class CheckInClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Check-in ---------------------------------------------------------
  public async performCheckIn(input: PerformCheckInInput): Promise<ApiResponse<CheckIn>> {
    return this.http.fetchJson<ApiResponse<CheckIn>>(`/check-ins`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async listCheckIns(args?: ListCheckInsArgs): Promise<ApiResponse<CheckIn[]>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<ApiResponse<CheckIn[]>>(`/check-ins${qs}`);
  }

  public async getCheckIn(id: UUID): Promise<ApiResponse<CheckInWithReservation>> {
    return this.http.fetchJson<ApiResponse<CheckInWithReservation>>(`/check-ins/${id}`);
  }

  // ---- Check-out --------------------------------------------------------
  public async performCheckOut(input: PerformCheckOutInput): Promise<ApiResponse<CheckOut>> {
    return this.http.fetchJson<ApiResponse<CheckOut>>(`/check-outs`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async listCheckOuts(args?: {
    establishment_id?: UUID;
    reservation_id?: UUID;
    page?: number;
    per_page?: number;
  }): Promise<ApiResponse<CheckOut[]>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<ApiResponse<CheckOut[]>>(`/check-outs${qs}`);
  }

  public async getCheckOut(id: UUID): Promise<ApiResponse<CheckOut>> {
    return this.http.fetchJson<ApiResponse<CheckOut>>(`/check-outs/${id}`);
  }

  // ---- Shift + Main courante (X2) --------------------------------------
  public async openShift(input: OpenShiftInput): Promise<ApiResponse<Shift>> {
    return this.http.fetchJson<ApiResponse<Shift>>(`/shifts`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async listShifts(args?: ListShiftsArgs): Promise<ApiResponse<Shift[]>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<ApiResponse<Shift[]>>(`/shifts${qs}`);
  }

  public async getCurrentShift(): Promise<ApiResponse<Shift | null>> {
    return this.http.fetchJson<ApiResponse<Shift | null>>(`/shifts/current`);
  }

  public async getShift(id: UUID): Promise<ApiResponse<Shift>> {
    return this.http.fetchJson<ApiResponse<Shift>>(`/shifts/${id}`);
  }

  public async handoverShift(id: UUID, input: HandoverShiftInput): Promise<ApiResponse<Shift>> {
    return this.http.fetchJson<ApiResponse<Shift>>(`/shifts/${id}/handover`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async closeShift(id: UUID, input: CloseShiftInput): Promise<ApiResponse<Shift>> {
    return this.http.fetchJson<ApiResponse<Shift>>(`/shifts/${id}/close`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async recordMainCouranteEntry(
    shiftId: UUID,
    input: RecordMainCouranteEntryInput,
  ): Promise<ApiResponse<MainCouranteEntry>> {
    return this.http.fetchJson<ApiResponse<MainCouranteEntry>>(
      `/shifts/${shiftId}/main-courante`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async listMainCourante(
    shiftId: UUID,
    args?: { requires_acknowledgement?: boolean },
  ): Promise<ApiResponse<MainCouranteEntry[]>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<ApiResponse<MainCouranteEntry[]>>(
      `/shifts/${shiftId}/main-courante${qs}`,
    );
  }
}
