/**
 * Module 4 -- Audit log viewer (ADR-0007).
 *
 * Mirrors `hotel-erp-api/app/Http/Controllers/Api/V1/Identity/AuditLogController.php`.
 * The `audit_logs` table is global (no RLS) but the controller SQL-scopes
 * non-platform-admin queries to the active establishment via the
 * `X-Establishment-Id` header.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  AuditLog,
  PaginatedResult,
  UUID,
} from "@hotel-erp/domain-types";

export interface ListAuditLogArgs {
  establishment_id?: UUID;
  actor_id?: UUID;
  action?: string;
  /** Fully-qualified class name of the audited model, e.g. `"App\\Domain\\Room\\Models\\Room"`. */
  auditable_type?: string;
  auditable_id?: UUID;
  /** Correlates a frontend action with the server's request_id (reads `X-Request-Id`). */
  request_id?: UUID;
  /** ISO-8601 timestamps (inclusive). */
  from?: string;
  to?: string;
  page?: number;
  per_page?: number;
}

export class AuditClient {
  public constructor(private readonly http: HttpClient) {}

  public async list(
    args?: ListAuditLogArgs,
  ): Promise<PaginatedResult<AuditLog>> {
    return this.http.fetchJson<PaginatedResult<AuditLog>>(
      "/audit-logs",
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }
}
