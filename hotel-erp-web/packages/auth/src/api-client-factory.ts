import { HotelErpClient } from "@hotel-erp/api-client";
import type { Session } from "./session";

export interface ApiClientFactoryOptions {
  session: Session | null;
  baseUrl?: string;
  /**
   * D-094 (G.1.4.2) — hook appelé sur 401 (token expiré). Doit
   * renvoyer un nouveau token (ex. via `POST /auth/refresh`) ou
   * `null` si le refresh échoue. Le HttpClient rejoue alors la
   * requête originale avec le nouveau token, ou la propage en 401
   * au caller si le refresh a échoué.
   */
  onUnauthorized?: () => Promise<string | null>;
}

/**
 * Build the per-session API client.
 *
 * Two tenant context headers can be set, independently:
 *   - X-Establishment-Id  → scopes reads/writes to one establishment
 *   - X-Group-Id          → scopes reads/writes to one group (siège)
 *
 * They are non-transitive: a group-scoped client CANNOT read
 * exploitation data of an establishment, and vice versa (P4 +
 * ADR-0031). The middleware `EnsureGroupContext` on the backend
 * validates the binding at request time.
 */
export function createApiClient(opts: ApiClientFactoryOptions): HotelErpClient {
  const headers: Record<string, string> = {};
  if (opts.session?.establishmentId) {
    headers["X-Establishment-Id"] = opts.session.establishmentId;
  }
  if (opts.session?.groupId) {
    headers["X-Group-Id"] = opts.session.groupId;
  }
  const client = new HotelErpClient({
    baseUrl: opts.baseUrl,
    token: opts.session?.token ?? null,
    locale: opts.session?.locale ?? "fr",
    extraHeaders: headers,
  });
  if (opts.onUnauthorized) {
    client.setOnUnauthorized(opts.onUnauthorized);
  }
  return client;
}
