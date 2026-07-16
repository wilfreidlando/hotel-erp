/**
 * Common types shared across the domain model and the API client.
 *
 * Mirrors the ADR-0005 response envelope shape:
 *   { data, meta, errors? } — see AGENTS.md for the canonical layout.
 */

export type UUID = string;
export type ISODateString = string;

/** Pagination cursor used by every paginated endpoint. */
export interface CursorMeta {
  next_cursor?: string;
  has_more?: boolean;
}

/** Standard server-time / causal-ordering metadata attached to every response. */
export interface ApiMeta extends CursorMeta {
  /** ULID — also returned in the `X-Request-Id` response header. */
  request_id: string;
  /** ISO-8601 UTC. The server clock at response time. */
  server_time?: ISODateString;
  /** Per-establishment Lamport sequence (only on endpoints with causal writes). */
  lamport_seq?: number;
}

/** Successful response shape (ADR-0005). */
export interface ApiResponse<T> {
  data: T;
  meta: ApiMeta;
}

/** One error item (a single error contributes one item). */
export interface ApiErrorItem {
  /** Stable SCREAMING_SNAKE_CASE — see the backend's `ErrorCode` enum. */
  code: string;
  message: string;
  /** Form-request field name when applicable. */
  field?: string;
  /** Free-form structured context for the error. */
  details?: Record<string, unknown>;
}

/** Error response envelope (ADR-0005). */
export interface ApiErrorResponse {
  data: null;
  errors: ApiErrorItem[];
  meta: ApiMeta;
}

/** Cursor-paginated list (most endpoints return this shape). */
export type PaginatedResult<T> = {
  data: T[];
  meta: ApiMeta & CursorMeta;
};

/** Laravel offset-paginated list (some endpoints return this shape). */
export interface LaravelPagedResult<T> {
  data: T[];
  links?: {
    first?: string | null;
    last?: string | null;
    prev?: string | null;
    next?: string | null;
  };
  meta?: {
    current_page: number;
    from: number | null;
    last_page: number;
    per_page: number;
    to: number | null;
    total: number;
    path?: string;
    request_id?: string;
    server_time?: ISODateString;
  };
}

/** Thrown by the api-client wrapper on non-2xx responses. */
export class ApiError extends Error {
  public readonly status: number;
  public readonly code: string;
  public readonly errors: ApiErrorItem[];
  public readonly request_id?: string;

  public constructor(
    status: number,
    body: ApiErrorResponse | { errors?: ApiErrorItem[] },
    request_id?: string,
  ) {
    const first = body.errors?.[0];
    super(first?.message ?? `HTTP ${status}`);
    this.name = "ApiError";
    this.status = status;
    this.code = first?.code ?? "INTERNAL_ERROR";
    this.errors = body.errors ?? [];
    this.request_id = request_id;
  }
}
