/**
 * Module 4 -- Audit log viewer (ADR-0007).
 *
 * Mirrors `hotel-erp-api/app/Http/Controllers/Api/V1/Identity/AuditLogController.php`,
 * mounted twice — `establishment/audit-logs` et `platform/audit-logs` —
 * le même contrôleur, deux points d'entrée par portail. La table
 * `audit_logs` est globale (pas de RLS) mais le contrôleur restreint
 * en SQL les requêtes non-admin-plateforme à l'établissement actif
 * (en-tête `X-Establishment-Id`).
 *
 * Bug réel corrigé (Chantier 27) : ce client ciblait `/audit-logs`,
 * une route qui n'a **jamais existé** à ce chemin (ni établissement,
 * ni plateforme) — `/platform/audit-logs` (le seul écran qui
 * consommait ce client) était en 404 systématique depuis sa création,
 * jamais détecté faute de test navigateur réel sur cet écran.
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
    scope: "establishment" | "platform",
    args?: ListAuditLogArgs,
  ): Promise<PaginatedResult<AuditLog>> {
    return this.http.fetchJson<PaginatedResult<AuditLog>>(
      `/${scope}/audit-logs`,
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }
}
