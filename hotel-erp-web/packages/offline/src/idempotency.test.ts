/**
 * Chantier 5, Lot 2 — `mintIdempotencyKey()` devient la seule
 * fonction de génération de clé côté client (ADR-0049 §2.5),
 * remplaçant le doublon `@hotel-erp/utils::uuidv7` qui, malgré son
 * nom, renvoyait un UUIDv4 brut sans jamais réécrire le nibble de
 * version — violation silencieuse d'ADR-0003 jamais détectée car son
 * propre test ne vérifiait que la forme générale d'un UUID, pas la
 * version. Ce test couvre précisément ce qui manquait.
 */
import { describe, expect, it } from "vitest";
import { mintIdempotencyKey } from "./idempotency";

describe("mintIdempotencyKey", () => {
  it("returns a valid UUID-shaped string", () => {
    const id = mintIdempotencyKey();
    expect(id).toMatch(/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/);
  });

  it("is version 7 (ADR-0003 — technical keys must be time-ordered)", () => {
    const id = mintIdempotencyKey();
    expect(id.charAt(14)).toBe("7");
  });

  it("generates unique values across calls", () => {
    const ids = new Set(Array.from({ length: 100 }, () => mintIdempotencyKey()));
    expect(ids.size).toBe(100);
  });

  it("is monotonically non-decreasing on its timestamp prefix (time-ordered)", () => {
    const first = mintIdempotencyKey();
    const second = mintIdempotencyKey();
    expect(second.slice(0, 13) >= first.slice(0, 13)).toBe(true);
  });
});
