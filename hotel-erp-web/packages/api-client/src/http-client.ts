/**
 * Low-level HTTP transport.
 *
 * One `HttpClient` per session. Holds the auth token, the locale
 * (for `Accept-Language` negotiation), and the base URL. Owns the
 * `fetch` call, header construction, JSON parsing, and `ApiError`
 * throwing.
 *
 * Module-level clients (auth.ts, rooms.ts, …) take an `HttpClient`
 * via the constructor. They never call `fetch` directly.
 */

import type { ApiMeta, ApiResponse, PaginatedResult } from "@hotel-erp/domain-types";

export class ApiError extends Error {
  public readonly status: number;
  public readonly body: unknown;
  public readonly code: string | undefined;
  public readonly requestId: string | undefined;
  public readonly field: string | undefined;
  public readonly errors: ReadonlyArray<{ code?: string; message?: string; field?: string }>;

  public constructor(status: number, body: unknown) {
    const errors =
      (body as { errors?: Array<{ code?: string; message?: string; field?: string }> } | null)?.errors ?? [];
    const first = errors[0];
    super(first?.message ?? `API error ${status}`);
    this.name = "ApiError";
    this.status = status;
    this.body = body;
    this.code = first?.code;
    this.field = first?.field;
    this.requestId = (body as { meta?: { request_id?: string } } | null)?.meta?.request_id;
    this.errors = errors;
  }

  /** Pretty-printed error message for toasts / logs. */
  public override toString(): string {
    if (this.code) return `[${this.code}] ${this.message}`;
    return this.message;
  }
}

/**
 * Thrown by a module client method whose backend route doesn't exist
 * yet — surfaces a clear runtime error instead of a silent 404.
 * Shared across modules (was duplicated in `maintenance.ts`, moved
 * here chantier 5, Lot 5, when Maintenance stopped needing it).
 */
export class BackendEndpointNotImplementedError extends Error {
  public constructor(message: string) {
    super(message);
    this.name = "BackendEndpointNotImplementedError";
  }
}

export interface HttpClientOptions {
  /** Override the base URL. Defaults to `NEXT_PUBLIC_API_BASE_URL`. */
  baseUrl?: string;
  /** Bearer token — sent as `Authorization: Bearer <token>` when set. */
  token?: string | null;
  /** Sent in the `Accept-Language` header. Defaults to `fr`. */
  locale?: string;
  /** Extra headers (e.g. `X-Establishment-Id` for tenant routing). */
  extraHeaders?: Record<string, string>;
  /** Default fetch timeout in ms. Defaults to 30 seconds. */
  timeoutMs?: number;
}

/**
 * Query string serializer. Drops null/undefined/empty-string values
 * and URL-encodes safely.
 */
export function toQueryString(params: Record<string, unknown> | undefined): string {
  if (!params) return "";
  const parts: string[] = [];
  for (const [k, v] of Object.entries(params)) {
    if (v === undefined || v === null || v === "") continue;
    if (Array.isArray(v)) {
      for (const item of v) {
        if (item === undefined || item === null || item === "") continue;
        parts.push(`${encodeURIComponent(k)}=${encodeURIComponent(String(item))}`);
      }
    } else if (typeof v === "object") {
      // Flatten nested objects via dot-notation (e.g. `filter.status`).
      for (const [subK, subV] of Object.entries(v as Record<string, unknown>)) {
        if (subV === undefined || subV === null || subV === "") continue;
        parts.push(
          `${encodeURIComponent(`${k}.${subK}`)}=${encodeURIComponent(String(subV))}`,
        );
      }
    } else {
      parts.push(`${encodeURIComponent(k)}=${encodeURIComponent(String(v))}`);
    }
  }
  return parts.length ? `?${parts.join("&")}` : "";
}

export class HttpClient {
  private readonly baseUrl: string;
  private token: string | null;
  private locale: string;
  private extraHeaders: Record<string, string>;
  private readonly timeoutMs: number;
  /** Optional refresh hook — called on 401 (token expired). */
  private onUnauthorized?: () => Promise<string | null>;

  public constructor(opts: HttpClientOptions = {}) {
    // Écart trouvé à l'audit (11 août 2026) : cette valeur de repli
    // référençait `NEXT_PUBLIC_API_URL`, une variable qui n'existe nulle
    // part ailleurs dans le monorepo — seule `NEXT_PUBLIC_API_BASE_URL`
    // est documentée (docs/operations/environment-variables.md) et
    // réellement définie en prod. Le repli silencieux vers
    // `localhost:8000` n'était donc jamais un vrai filet de sécurité.
    this.baseUrl = opts.baseUrl ?? process.env.NEXT_PUBLIC_API_BASE_URL ?? "http://localhost:8000/api/v1";
    this.token = opts.token ?? null;
    this.locale = opts.locale ?? "fr";
    this.extraHeaders = opts.extraHeaders ?? {};
    this.timeoutMs = opts.timeoutMs ?? 30_000;
  }

  public setToken(token: string | null): void {
    this.token = token;
  }

  public setLocale(locale: string): void {
    this.locale = locale;
  }

  public setHeader(name: string, value: string | null): void {
    if (value === null) {
      delete this.extraHeaders[name];
    } else {
      this.extraHeaders[name] = value;
    }
  }

  /**
   * Alias for {@link setHeader} matching the legacy ergonomics of
   * `extraHeaders` configuration. Kept for back-compat with tests and
   * early integrations.
   */
  public setExtraHeader(name: string, value: string | null): void {
    this.setHeader(name, value);
  }

  /**
   * Set a refresh hook that resolves a new token or null.
   * Called automatically on a 401 response before retrying once.
   */
  public setOnUnauthorized(fn: () => Promise<string | null>): void {
    this.onUnauthorized = fn;
  }

  /**
   * Bind the request stream to a specific group (`X-Group-Id` header).
   *
   * The group portal never has a non-null groupId (the server-side
   * `EnsureGroupContext` middleware would reject the request). When the
   * portal switches between establishments owned by different groups,
   * the boundary is explicit — there is no implicit fallback.
   *
   * Mirrors `setHeader("X-Establishment-Id", id)`; both headers may
   * coexist on a request when a user holds roles in both perimeters
   * (e.g. a group controller browsing a single establishment), see
   * [ADR-0031 §3.2](../docs/02-architecture/decisions/0031-three-portails.md).
   */
  public setGroup(groupId: string | null): void {
    this.setHeader("X-Group-Id", groupId);
  }

  /**
   * Build the full URL — relative paths are joined to the base URL.
   */
  private buildUrl(path: string, params?: Record<string, unknown>): string {
    const base = path.startsWith("http")
      ? path
      : `${this.baseUrl}${path.startsWith("/") ? path : "/" + path}`;
    return base + toQueryString(params);
  }

  /**
   * The single `fetch` entry point. Returns the parsed JSON envelope.
   * Throws `ApiError` on non-2xx responses.
   *
   * On 401, attempts a single refresh-then-retry via the configured
   * `onUnauthorized` hook. If refresh fails, the original 401 surfaces.
   */
  public async fetchJson<T>(
    path: string,
    init: RequestInit = {},
    opts: { params?: Record<string, unknown>; signal?: AbortSignal } = {},
  ): Promise<T> {
    return this.fetchJsonInternal(path, init, opts, /* retry */ true);
  }

  private async fetchJsonInternal<T>(
    path: string,
    init: RequestInit,
    opts: { params?: Record<string, unknown>; signal?: AbortSignal },
    allowRetry: boolean,
  ): Promise<T> {
    const url = this.buildUrl(path, opts.params);
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), this.timeoutMs);

    // Forward caller-supplied abort.
    if (opts.signal) {
      if (opts.signal.aborted) controller.abort();
      else opts.signal.addEventListener("abort", () => controller.abort(), { once: true });
    }

    try {
      const res = await fetch(url, {
        ...init,
        signal: controller.signal,
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "Accept-Language": this.locale,
          ...(this.token ? { Authorization: `Bearer ${this.token}` } : {}),
          ...this.extraHeaders,
          ...(init.headers ?? {}),
        },
      });

      if (!res.ok) {
        const body = await res.json().catch(() => null);

        // 401 — try a single refresh + retry.
        if (res.status === 401 && allowRetry && this.onUnauthorized) {
          const fresh = await this.onUnauthorized();
          if (fresh) {
            this.token = fresh;
            return this.fetchJsonInternal(path, init, opts, /* retry */ false);
          }
        }

        throw new ApiError(res.status, body);
      }

      // 204 No Content.
      if (res.status === 204) return undefined as unknown as T;
      return (await res.json()) as T;
    } finally {
      clearTimeout(timeout);
    }
  }

  /**
   * GET a binary response (PDF download) with the same auth headers
   * as `fetchJson`, but returning a `Blob` instead of parsing JSON —
   * the bearer token lives in `localStorage`, not a cookie (ADR-0034),
   * so a plain `<a href>` can never carry it. The caller turns the
   * blob into an object URL to open/save it.
   */
  public async fetchBlob(
    path: string,
    opts: { params?: Record<string, unknown>; signal?: AbortSignal } = {},
  ): Promise<Blob> {
    const url = this.buildUrl(path, opts.params);
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), this.timeoutMs);
    if (opts.signal) {
      if (opts.signal.aborted) controller.abort();
      else opts.signal.addEventListener("abort", () => controller.abort(), { once: true });
    }

    try {
      const res = await fetch(url, {
        signal: controller.signal,
        headers: {
          Accept: "application/pdf",
          "Accept-Language": this.locale,
          ...(this.token ? { Authorization: `Bearer ${this.token}` } : {}),
          ...this.extraHeaders,
        },
      });
      if (!res.ok) {
        const body = await res.json().catch(() => null);
        throw new ApiError(res.status, body);
      }
      return await res.blob();
    } finally {
      clearTimeout(timeout);
    }
  }

  /**
   * Multipart upload (file). Used for document / photo upload
   * (M39, M3 photos de catégories de chambres). Accepts a `FormData`
   * whose entries are sent as-is — caller is responsible for
   * assembling the right field names.
   *
   * The same onUnauthorized retry path applies. The auth token is
   * attached but `Content-Type` is left unset so the browser sets the
   * proper `multipart/form-data; boundary=…` header.
   */
  public async fetchFormData<T>(
    path: string,
    form: FormData,
    opts: { params?: Record<string, unknown>; signal?: AbortSignal } = {},
  ): Promise<T> {
    const url = this.buildUrl(path, opts.params);
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), this.timeoutMs);

    if (opts.signal) {
      if (opts.signal.aborted) controller.abort();
      else opts.signal.addEventListener("abort", () => controller.abort(), { once: true });
    }

    try {
      const doFetch = (): Promise<Response> => fetch(url, {
        method: "POST",
        body: form,
        signal: controller.signal,
        headers: {
          Accept: "application/json",
          "Accept-Language": this.locale,
          ...(this.token ? { Authorization: `Bearer ${this.token}` } : {}),
          ...this.extraHeaders,
        },
      });

      let res = await doFetch();

      // 401 — single refresh + retry.
      if (res.status === 401 && this.onUnauthorized) {
        const fresh = await this.onUnauthorized();
        if (fresh) {
          this.token = fresh;
          res = await doFetch();
        }
      }

      if (!res.ok) {
        const body = await res.json().catch(() => null);
        throw new ApiError(res.status, body);
      }

      return (await res.json()) as T;
    } finally {
      clearTimeout(timeout);
    }
  }

  /** Convenience: GET a path and unwrap the `{ data, meta }` envelope. */
  public async get<T>(path: string, params?: Record<string, unknown>): Promise<T> {
    const envelope = await this.fetchJson<ApiResponse<T>>(path, {}, { params });
    return envelope.data;
  }

  /** GET a paginated path. Returns the data array + the next cursor
   *  (read from `links.next` or `meta.next_cursor`). */
  public async getPage<T>(
    path: string,
    params?: Record<string, unknown>,
  ): Promise<{ data: T[]; items: T[]; nextCursor: string | null; meta: ApiMeta & { links?: { next?: string | null } } }> {
    const envelope = await this.fetchJson<
      ApiResponse<T[]> & { links?: { next?: string | null }; meta?: { next_cursor?: string | null } }
    >(path, {}, { params });
    return {
      data: envelope.data,
      items: envelope.data,
      nextCursor: envelope.links?.next ?? envelope.meta?.next_cursor ?? null,
      meta: envelope.meta as ApiMeta & { links?: { next?: string | null } },
    };
  }
}
