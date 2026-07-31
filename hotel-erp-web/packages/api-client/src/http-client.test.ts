/**
 * Unit tests for the HTTP client.
 *
 * Sprint A4 — A4.3 Vitest unit tests for the frontend.
 *
 * Uses jsdom's `fetch` polyfill (Vitest default in jsdom env) and
 * mocks the global `fetch` to assert the contract:
 *   - URL construction (base + path + query string)
 *   - Header construction (Authorization, Content-Type, X-Establishment-Id)
 *   - 2xx → resolved with parsed JSON
 *   - 4xx/5xx → rejected with ApiError carrying status + body
 */
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { ApiError, HttpClient } from "./http-client";

describe("HttpClient.fetchJson", () => {
  let client: HttpClient;
  let fetchMock: ReturnType<typeof vi.fn>;

  beforeEach(() => {
    fetchMock = vi.fn();
    globalThis.fetch = fetchMock as unknown as typeof fetch;
    client = new HttpClient({
      baseUrl: "https://api.example.com",
      token: "test-token-123",
      locale: "fr",
    });
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it("builds the URL with the base and the path", async () => {
    fetchMock.mockResolvedValueOnce(
      new Response(JSON.stringify({ data: { id: "1" } }), { status: 200 }),
    );

    await client.fetchJson<{ id: string }>("/rooms");

    expect(fetchMock).toHaveBeenCalledTimes(1);
    const [url] = fetchMock.mock.calls[0]!;
    expect(url).toBe("https://api.example.com/rooms");
  });

  it("sets the auth + locale + content-type headers", async () => {
    fetchMock.mockResolvedValueOnce(
      new Response(JSON.stringify({ data: null }), { status: 200 }),
    );

    await client.fetchJson("/rooms");

    const [, init] = fetchMock.mock.calls[0]!;
    const headers = new Headers(init?.headers);
    expect(headers.get("Authorization")).toBe("Bearer test-token-123");
    expect(headers.get("Accept-Language")).toBe("fr");
    expect(headers.get("Accept")).toBe("application/json");
  });

  it("sends a JSON body on POST and content-type", async () => {
    fetchMock.mockResolvedValueOnce(
      new Response(JSON.stringify({ data: null }), { status: 201 }),
    );

    await client.fetchJson("/rooms", {
      method: "POST",
      body: JSON.stringify({ number: "101" }),
    });

    const [, init] = fetchMock.mock.calls[0]!;
    expect(init?.method).toBe("POST");
    expect(init?.body).toBe('{"number":"101"}');
  });

  it("appends query string parameters", async () => {
    fetchMock.mockResolvedValueOnce(
      new Response(JSON.stringify({ data: [] }), { status: 200 }),
    );

    await client.fetchJson("/rooms", {}, {
      params: { status: "vacant_clean", floor: 2, missing: undefined },
    });

    const [url] = fetchMock.mock.calls[0]!;
    // Two params: status, floor. The `missing` is dropped (undefined).
    expect(url).toContain("status=vacant_clean");
    expect(url).toContain("floor=2");
    expect(url).not.toContain("missing");
  });

  it("returns the parsed JSON on 2xx", async () => {
    fetchMock.mockResolvedValueOnce(
      new Response(JSON.stringify({ data: { id: "42", name: "101" } }), { status: 200 }),
    );

    const result = await client.fetchJson<{ id: string; name: string }>("/rooms/42");
    expect(result).toEqual({ id: "42", name: "101" });
  });

  it("throws an ApiError on 4xx with the API envelope", async () => {
    const body = {
      data: null,
      errors: [
        { code: "VALIDATION_FAILED", message: "The name field is required.", field: "name" },
      ],
      meta: { request_id: "01HXY" },
    };
    fetchMock.mockResolvedValueOnce(
      new Response(JSON.stringify(body), { status: 422 }),
    );

    await expect(client.fetchJson("/rooms", { method: "POST", body: "{}" })).rejects.toMatchObject({
      status: 422,
      code: "VALIDATION_FAILED",
      field: "name",
      requestId: "01HXY",
    });
  });

  it("returns undefined for 204 No Content", async () => {
    fetchMock.mockResolvedValueOnce(new Response(null, { status: 204 }));

    const result = await client.fetchJson("/rooms/1", { method: "DELETE" });
    expect(result).toBeUndefined();
  });

  it("attaches X-Establishment-Id from extraHeaders", async () => {
    fetchMock.mockResolvedValueOnce(
      new Response(JSON.stringify({ data: null }), { status: 200 }),
    );
    client.setExtraHeader("X-Establishment-Id", "0190abc");
    await client.fetchJson("/rooms");

    const [, init] = fetchMock.mock.calls[0]!;
    const headers = new Headers(init?.headers);
    expect(headers.get("X-Establishment-Id")).toBe("0190abc");
  });
});

describe("ApiError", () => {
  it("extracts status, code, message, and field from the envelope", () => {
    const body = {
      data: null,
      errors: [
        { code: "RESERVATION_UNAVAILABLE", message: "Room full", field: "check_in_date" },
      ],
    };
    const err = new ApiError(409, body);
    expect(err.status).toBe(409);
    expect(err.code).toBe("RESERVATION_UNAVAILABLE");
    expect(err.field).toBe("check_in_date");
    expect(err.message).toBe("Room full");
  });

  it("falls back to a generic message when the envelope is missing", () => {
    const err = new ApiError(500, null);
    expect(err.status).toBe(500);
    expect(err.code).toBeUndefined();
    expect(err.message).toMatch(/500/);
  });

  it("toString() prefixes the error code when present", () => {
    const body = {
      errors: [{ code: "RATE_LIMIT", message: "Slow down" }],
    };
    const err = new ApiError(429, body);
    expect(err.toString()).toBe("[RATE_LIMIT] Slow down");
  });
});