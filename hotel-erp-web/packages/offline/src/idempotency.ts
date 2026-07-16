/**
 * Idempotency — UUID v7 for offline writes.
 * ADR-0003 mandates UUID v7 for technical keys (time-ordered).
 * Zero-dep: uses crypto.randomUUID (browser-native) and rewrites
 * the version bits to v7 for time-ordering.
 */

export function mintIdempotencyKey(): string {
  const c =
    typeof globalThis !== "undefined" && globalThis.crypto
      ? globalThis.crypto
      : null;
  if (c && "randomUUID" in c) {
    return v4ToV7(c.randomUUID());
  }
  return `m-${Date.now()}-${Math.random().toString(36).slice(2, 12)}`;
}

function v4ToV7(v4: string): string {
  const ts = Date.now();
  const tsHex = ts.toString(16).padStart(12, "0");
  const rest = v4.replace(/-/g, "").slice(12);
  const va = "7" + rest.slice(1, 4) + rest.slice(4, 7) + rest.slice(7, 8) + "8" + rest.slice(9);
  return (
    `${tsHex.slice(0, 8)}-${tsHex.slice(8, 12)}-${va.slice(0, 4)}-${va.slice(4, 8)}-${va.slice(8, 20)}`
  ).toLowerCase();
}

export function withIdempotencyKey<T extends { id?: string }>(payload: T): T & { id: string } {
  return {
    ...payload,
    id: payload.id ?? mintIdempotencyKey(),
  };
}
