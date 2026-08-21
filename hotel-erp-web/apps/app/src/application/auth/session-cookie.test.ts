/**
 * Tests unitaires — effacement du cookie de routage (F9, audit
 * frontend 2026-08-21 §7.9).
 *
 * Prouve :
 *   - `clearRoutingCookieLocally()` pose bien un cookie avec une date
 *     d'expiration passée (mécanisme standard de suppression côté
 *     `document.cookie`). Avec `HttpOnly=true`, le navigateur refuse
 *     silencieusement l'opération — c'est documenté et c'est la
 *     raison pour laquelle le chemin serveur existe ;
 *   - `clearRoutingCookie()` tente systématiquement le clear local,
 *     puis l'appel serveur, et ne propage aucune erreur quand le
 *     serveur est injoignable (réseau coupé, backend down). C'est la
 *     garantie du « best-effort + defense-in-depth » de F9.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import {
  SESSION_COOKIE_NAME,
  clearRoutingCookie,
  clearRoutingCookieLocally,
} from "./session-cookie";

describe("clearRoutingCookieLocally", () => {
  it("writes a past-expiration entry to document.cookie on the same path", () => {
    const setter = vi.fn();
    const originalDescriptor = Object.getOwnPropertyDescriptor(document, "cookie");
    Object.defineProperty(document, "cookie", {
      configurable: true,
      get: () => "",
      set: setter,
    });

    try {
      clearRoutingCookieLocally();
    } finally {
      if (originalDescriptor) {
        Object.defineProperty(document, "cookie", originalDescriptor);
      } else {
        delete (document as unknown as { cookie?: string }).cookie;
      }
    }

    expect(setter).toHaveBeenCalledTimes(1);
    const written = setter.mock.calls[0]![0] as string;
    expect(written.startsWith(`${SESSION_COOKIE_NAME}=;`)).toBe(true);
    expect(written).toContain("expires=Thu, 01 Jan 1970");
    expect(written).toContain("path=/");
  });

  it("swallows errors raised by the cookie jar", () => {
    const originalDescriptor = Object.getOwnPropertyDescriptor(document, "cookie");
    Object.defineProperty(document, "cookie", {
      configurable: true,
      get: () => {
        throw new Error("cookie jar locked");
      },
      set: () => {
        throw new Error("cookie jar locked");
      },
    });

    try {
      expect(() => clearRoutingCookieLocally()).not.toThrow();
    } finally {
      if (originalDescriptor) {
        Object.defineProperty(document, "cookie", originalDescriptor);
      }
    }
  });

  it("is a no-op when document is undefined (server-side / Node env)", () => {
    const originalDocument = (globalThis as { document?: unknown }).document;
    delete (globalThis as { document?: unknown }).document;

    try {
      expect(() => clearRoutingCookieLocally()).not.toThrow();
    } finally {
      (globalThis as { document?: unknown }).document = originalDocument;
    }
  });
});

describe("clearRoutingCookie", () => {
  let fetchMock: ReturnType<typeof vi.fn>;
  let originalFetch: typeof fetch;

  beforeEach(() => {
    originalFetch = globalThis.fetch;
    fetchMock = vi.fn();
    globalThis.fetch = fetchMock as unknown as typeof fetch;
  });

  afterEach(() => {
    globalThis.fetch = originalFetch;
  });

  it("attempts the local clear, then calls the server DELETE", async () => {
    fetchMock.mockResolvedValueOnce(new Response("{}", { status: 200 }));

    await clearRoutingCookie();

    expect(fetchMock).toHaveBeenCalledTimes(1);
    const [url, init] = fetchMock.mock.calls[0]!;
    expect(url).toBe("/api/session");
    expect(init?.method).toBe("DELETE");
  });

  it("still attempts the local clear even when the server is unreachable", async () => {
    fetchMock.mockRejectedValueOnce(new Error("network down"));

    const setter = vi.fn();
    const originalDescriptor = Object.getOwnPropertyDescriptor(document, "cookie");
    Object.defineProperty(document, "cookie", {
      configurable: true,
      get: () => "",
      set: setter,
    });

    await expect(clearRoutingCookie()).resolves.toBeUndefined();

    expect(setter).toHaveBeenCalledTimes(1);
    expect(fetchMock).toHaveBeenCalledTimes(1);

    if (originalDescriptor) {
      Object.defineProperty(document, "cookie", originalDescriptor);
    }
  });

  it("does not throw when the server DELETE returns a 5xx", async () => {
    fetchMock.mockResolvedValueOnce(new Response("{}", { status: 503 }));

    await expect(clearRoutingCookie()).resolves.toBeUndefined();
    expect(fetchMock).toHaveBeenCalledTimes(1);
  });
});
