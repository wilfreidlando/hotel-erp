export interface FormatDateOptions {
  locale?: string;
  showTime?: boolean;
}

export function formatDate(
  iso: string | null | undefined,
  options: FormatDateOptions = {},
): string {
  const { locale = "fr", showTime = false } = options;
  if (!iso) return "—";
  try {
    return new Intl.DateTimeFormat(locale, {
      year: "numeric",
      month: "short",
      day: "2-digit",
      ...(showTime ? { hour: "2-digit", minute: "2-digit" } : {}),
    }).format(new Date(iso));
  } catch {
    return iso;
  }
}

export function formatDateTime(
  iso: string | null | undefined,
  locale: string = "fr",
): string {
  return formatDate(iso, { locale, showTime: true });
}

export function toIsoDate(d: Date = new Date()): string {
  return d.toISOString().slice(0, 10);
}

export function addDays(iso: string, days: number): string {
  const d = new Date(iso);
  d.setDate(d.getDate() + days);
  return d.toISOString().slice(0, 10);
}

export function truncate(s: string, max: number = 80): string {
  return s.length <= max ? s : s.slice(0, max - 1) + "…";
}

export function initials(name: string | null | undefined): string {
  if (!name) return "??";
  return name
    .split(/[\s-]+/)
    .filter(Boolean)
    .slice(0, 3)
    .map((p) => p[0]?.toUpperCase() ?? "")
    .join("");
}

export function sleep(ms: number): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

export function uuidv7(): string {
  const c =
    typeof globalThis !== "undefined" && globalThis.crypto
      ? globalThis.crypto
      : null;
  if (c && "randomUUID" in c) return c.randomUUID();
  return `m-${Date.now()}-${Math.random().toString(36).slice(2, 12)}`;
}

/** Alias kept for clarity at call sites. */
export const mintIdempotencyKey = uuidv7;
