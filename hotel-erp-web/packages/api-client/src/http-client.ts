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

import type { ApiResponse } from "@hotel-erp/domain-types";

export class ApiError extends Error {
  public readonly status: number;
  public readonly body: unknown;
  public readonly code: string | undefined;
  public readonly requestId: string | undefined;
  public readonly field: string | undefined;

  public constructor(status: number, body: unknown) {
    const first = (body as { errors?: Array<{ code: string; message: string; field?: string }> } | null)
      ?.errors?.[0];
    super(first?.message ?? `API error ${status}`);
    this.name = "ApiError";
    this.status = status;
    this.body = body;
    this.code = first?.code;
    this.field = first?.field;
    this.requestId = (body as { meta?: { request_id?: string } } | null)?.meta?.request_id;
  }
}

export interface HttpClientOptions {
  /** Override the base URL. Defaults to `NEXT_PUBLIC_API_URL`. */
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

export class HttpClient {
  private readonly baseUrl: string;
  private token: string | null;
  private locale: string;
  private extraHeaders: Record<string, string>;
  private readonly timeoutMs: number;

  public constructor(opts: HttpClientOptions = {}) {
    this.baseUrl = opts.baseUrl ?? process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api/v1";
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
   * The single `fetch` entry point. Returns the parsed JSON. Throws
   * `ApiError` on non-2xx responses (including the 202 MFA branch —
   * callers inspect `ApiError.status === 202`).
   */
  public async fetchJson<T>(path: string, init: RequestInit = {}): Promise<T> {
    const url = path.startsWith("http")
      ? path
      : `${this.baseUrl}${path.startsWith("/") ? path : "/" + path}`;

    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), this.timeoutMs);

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
        throw new ApiError(res.status, body);
      }

      // 204 No Content.
      if (res.status === 204) return undefined as unknown as T;
      return (await res.json()) as T;
    } finally {
      clearTimeout(timeout);
    }
  }

  /** Convenience: GET a path and unwrap the `{ data, meta }` envelope. */
  public async get<T>(path: string): Promise<T> {
    const envelope = await this.fetchJson<ApiResponse<T>>(path);
    return envelope.data;
  }
}
