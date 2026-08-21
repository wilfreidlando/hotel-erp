/**
 * F5 — Garantit que `listKitchenTickets` rend l'enveloppe paginée
 * (ADR-0005) promise au frontend. Si la réponse redevenait un tableau
 * brut, l'écran `/kds` replanterait avec
 * `(tickets.data ?? []).map is not a function`.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { HttpClient } from "../http-client";
import { PosClient } from "./pos";

describe("PosClient.listKitchenTickets", () => {
  let fetchMock: ReturnType<typeof vi.fn>;
  let http: HttpClient;
  let client: PosClient;

  beforeEach(() => {
    fetchMock = vi.fn();
    globalThis.fetch = fetchMock as unknown as typeof fetch;
    http = new HttpClient({
      baseUrl: "https://api.example.com",
      token: "test-token",
      locale: "fr",
    });
    client = new PosClient(http);
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it("returns the paginated envelope (data + meta), not a bare array", async () => {
    const envelope = {
      data: [
        {
          id: "line-1",
          sale_id: "sale-1",
          sale_number: "R-001",
          table_number: "12",
          station: "KITCHEN",
          item_name: "Steak frites",
          quantity: "1",
          modifiers: ["sans_gluten"],
          notes: null,
          status: "sent_to_kitchen",
          sent_at: "2026-08-21T08:00:00+00:00",
          prepared_at: null,
          served_at: null,
          age_seconds: 120,
        },
      ],
      meta: { request_id: "req-123", server_time: "2026-08-21T08:00:01+00:00" },
    };
    fetchMock.mockResolvedValueOnce(
      new Response(JSON.stringify(envelope), { status: 200 }),
    );

    const result = await client.listKitchenTickets();

    expect(result).toEqual(envelope);
    expect(Array.isArray(result)).toBe(false);
    expect(Array.isArray(result.data)).toBe(true);
    expect(result.data).toHaveLength(1);
    const first = result.data[0]!;
    expect(first.status).toBe("sent_to_kitchen");
    expect(first.item_name).toBe("Steak frites");
  });

  it("passes the station query parameter when provided", async () => {
    fetchMock.mockResolvedValueOnce(
      new Response(JSON.stringify({ data: [], meta: { request_id: "x", server_time: "y" } }), { status: 200 }),
    );

    await client.listKitchenTickets("BAR");

    const [url] = fetchMock.mock.calls[0]!;
    expect(url).toContain("station=BAR");
  });

  it("exposes the page consumer's data path (data.data)", async () => {
    const envelope = {
      data: [
        {
          id: "line-1",
          sale_id: "sale-1",
          sale_number: "R-001",
          table_number: null,
          station: "BAR",
          item_name: "Bière",
          quantity: "2",
          modifiers: [],
          notes: null,
          status: "ready",
          sent_at: "2026-08-21T08:00:00+00:00",
          prepared_at: "2026-08-21T08:05:00+00:00",
          served_at: null,
          age_seconds: 300,
        },
      ],
      meta: { request_id: "x", server_time: "y" },
    };
    fetchMock.mockResolvedValueOnce(
      new Response(JSON.stringify(envelope), { status: 200 }),
    );

    const result = await client.listKitchenTickets();

    // Le consommateur de page (KDS) lit `tickets.data?.data ?? []` —
    // c'est ce chemin qui était cassé dans l'écart F5.
    expect(result.data).toBeInstanceOf(Array);
    expect(result.data).toHaveLength(1);
    expect(result.data[0]!.item_name).toBe("Bière");
  });
});
