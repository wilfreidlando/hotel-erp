/**
 * M27 / M28 / M40 — Reviews + Complaints + BI client (Sprint C6).
 */
import type { HttpClient } from "../http-client";
import type { ApiResponse } from "@hotel-erp/domain-types";

export type ReviewSource = "INTERNAL" | "BOOKING" | "GOOGLE" | "TRIPADVISOR" | "EXPEDIA" | "AIRBNB" | "DIRECT";

export interface ReviewDTO {
  id: string;
  establishment_id: string;
  guest_id: string;
  reservation_id: string | null;
  source: ReviewSource;
  language: string;
  score: number;
  is_promoter: boolean;
  is_passive: boolean;
  is_detractor: boolean;
  comment: string | null;
  posted_at: string | null;
  responded_at: string | null;
  response_text: string | null;
  responded_by_user_id: string | null;
}

export type ComplaintSeverity = "LOW" | "MEDIUM" | "HIGH" | "CRITICAL";
export type ComplaintStatus = "OPEN" | "INVESTIGATING" | "RESOLVED" | "CLOSED";

export interface ComplaintDTO {
  id: string;
  establishment_id: string;
  guest_id: string;
  reservation_id: string | null;
  category: string;
  severity: ComplaintSeverity;
  severity_label: string;
  sla_hours: number;
  description: string;
  status: ComplaintStatus;
  status_label: string;
  is_terminal: boolean;
  assigned_to_user_id: string | null;
  sla_deadline_at: string | null;
  is_overdue: boolean;
  resolved_at: string | null;
  resolution_notes: string | null;
}

export interface KpiSnapshotDTO {
  id: string;
  establishment_id: string;
  snapshot_date: string;
  occupancy_pct: number;
  rooms_sold: number;
  rooms_available: number;
  total_revenue_cents: number;
  room_revenue_cents: number;
  fb_revenue_cents: number;
  other_revenue_cents: number;
  total_reservations: number;
  check_ins: number;
  check_outs: number;
  no_shows: number;
  cancellations: number;
  // Chantier 29 (suite) — ADR-0005 : jamais de float sur un montant.
  // Le backend renvoie désormais une chaîne (`KpiSnapshotResource`).
  adr_cents: string;
  revpar_cents: string;
}

export class ReputationComplaintBiClient {
  public constructor(private readonly http: HttpClient) {}

  // ─── Reviews ────────────────────────────────────────────────────────

  public async listReviews(opts: {
    source?: ReviewSource;
    from?: string;
    to?: string;
    min_score?: number;
  } = {}): Promise<ApiResponse<ReviewDTO[]>> {
    const params: Record<string, string> = {};
    if (opts.source) params.source = opts.source;
    if (opts.from) params.from = opts.from;
    if (opts.to) params.to = opts.to;
    if (opts.min_score !== undefined) params.min_score = String(opts.min_score);
    return this.http.fetchJson<ApiResponse<ReviewDTO[]>>("/establishment/reviews", {}, { params });
  }

  public async reviewAggregate(): Promise<ApiResponse<{
    by_source: Array<{ source: ReviewSource; avg_score: number; n: number }>;
    trend_12mo: Array<{ month: string; avg_score: number }>;
    nps: { score: number | null; sample: number; promoters: number; detractors: number };
  }>> {
    return this.http.fetchJson<ApiResponse<{
      by_source: Array<{ source: ReviewSource; avg_score: number; n: number }>;
      trend_12mo: Array<{ month: string; avg_score: number }>;
      nps: { score: number | null; sample: number; promoters: number; detractors: number };
    }>>("/establishment/reviews/aggregate");
  }

  public async respondToReview(id: string, responseText: string): Promise<ApiResponse<ReviewDTO>> {
    return this.http.fetchJson<ApiResponse<ReviewDTO>>(
      `/establishment/reviews/${id}/respond`,
      { method: "POST", body: JSON.stringify({ response_text: responseText }) },
    );
  }

  public async storeReview(input: {
    establishment_id: string;
    guest_id: string;
    reservation_id?: string | null;
    source: ReviewSource;
    language?: string;
    score: number;
    comment?: string | null;
    posted_at?: string | null;
    external_id?: string | null;
  }): Promise<ApiResponse<ReviewDTO>> {
    return this.http.fetchJson<ApiResponse<ReviewDTO>>(
      "/establishment/reviews",
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  // ─── Complaints ───────────────────────────────────────────────────

  public async listComplaints(opts: {
    status?: ComplaintStatus;
    severity?: ComplaintSeverity;
    overdue?: boolean;
  } = {}): Promise<ApiResponse<ComplaintDTO[]>> {
    const params: Record<string, string> = {};
    if (opts.status) params.status = opts.status;
    if (opts.severity) params.severity = opts.severity;
    if (opts.overdue) params.overdue = "1";
    return this.http.fetchJson<ApiResponse<ComplaintDTO[]>>("/establishment/complaints", {}, { params });
  }

  public async openComplaint(input: {
    establishment_id: string;
    guest_id: string;
    reservation_id?: string | null;
    category: string;
    severity: ComplaintSeverity;
    description: string;
    assigned_to_user_id?: string | null;
  }): Promise<ApiResponse<ComplaintDTO>> {
    return this.http.fetchJson<ApiResponse<ComplaintDTO>>(
      "/establishment/complaints",
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async transitionComplaint(id: string, status: ComplaintStatus, resolution_notes?: string): Promise<ApiResponse<ComplaintDTO>> {
    return this.http.fetchJson<ApiResponse<ComplaintDTO>>(
      `/establishment/complaints/${id}/status`,
      { method: "PATCH", body: JSON.stringify({ status, resolution_notes }) },
    );
  }

  public async assignComplaint(id: string, assigned_to_user_id: string): Promise<ApiResponse<ComplaintDTO>> {
    return this.http.fetchJson<ApiResponse<ComplaintDTO>>(
      `/establishment/complaints/${id}/assign`,
      { method: "POST", body: JSON.stringify({ assigned_to_user_id }) },
    );
  }

  public async resolveComplaint(id: string, resolution_notes: string): Promise<ApiResponse<ComplaintDTO>> {
    return this.http.fetchJson<ApiResponse<ComplaintDTO>>(
      `/establishment/complaints/${id}/resolve`,
      { method: "POST", body: JSON.stringify({ resolution_notes }) },
    );
  }

  // ─── BI ───────────────────────────────────────────────────────────

  public async kpis(opts: { from?: string; to?: string } = {}): Promise<ApiResponse<KpiSnapshotDTO[]>> {
    const params: Record<string, string> = {};
    if (opts.from) params.from = opts.from;
    if (opts.to) params.to = opts.to;
    return this.http.fetchJson<ApiResponse<KpiSnapshotDTO[]>>("/establishment/bi/kpis", {}, { params });
  }

  public async runKpiSnapshot(date?: string): Promise<ApiResponse<KpiSnapshotDTO[]>> {
    const params: Record<string, string> = {};
    if (date) params.date = date;
    return this.http.fetchJson<ApiResponse<KpiSnapshotDTO[]>>(
      "/establishment/bi/kpis/run",
      { method: "POST", body: JSON.stringify({}) },
    );
  }

  public async revenueBreakdown(opts: { from?: string; to?: string } = {}): Promise<ApiResponse<{
    period: { from: string | null; to: string | null; days: number };
    totals: {
      rooms_sold: number;
      total_revenue_cents: number;
      room_revenue_cents: number;
      fb_revenue_cents: number;
      other_revenue_cents: number;
      check_ins: number;
      check_outs: number;
      cancellations: number;
    };
    averages: { occupancy_pct: number; adr_cents: string; revpar_cents: string };
  }>> {
    const params: Record<string, string> = {};
    if (opts.from) params.from = opts.from;
    if (opts.to) params.to = opts.to;
    return this.http.fetchJson("/establishment/bi/reports/revenue-breakdown", {}, { params });
  }
}