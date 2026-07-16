/**
 * Typed environment reader (zero-dep).
 * Only `NEXT_PUBLIC_*` variables are inlined into the browser bundle.
 */

function readString(key: string, fallback: string): string {
  if (typeof process === "undefined") return fallback;
  const v = process.env[key];
  return typeof v === "string" && v.length > 0 ? v : fallback;
}

function readEnum<T extends string>(
  key: string,
  allowed: readonly T[],
  fallback: T,
): T {
  const v = readString(key, fallback);
  return (allowed as readonly string[]).includes(v) ? (v as T) : fallback;
}

export const env = {
  apiBaseUrl: readString("NEXT_PUBLIC_API_BASE_URL", "http://localhost:8000/api/v1"),
  powerSyncUrl: readString("NEXT_PUBLIC_POWERSYNC_URL", "http://localhost:8080"),
  locale: readEnum("NEXT_PUBLIC_LOCALE", ["fr", "en"] as const, "fr"),
  appName: readString("NEXT_PUBLIC_APP_NAME", "Hotel ERP"),
} as const;

export type Env = typeof env;
