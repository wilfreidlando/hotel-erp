/**
 * Small helpers used across the app.
 */

import { clsx, type ClassValue } from "clsx";
import { twMerge } from "tailwind-merge";

export function cn(...inputs: ClassValue[]): string {
  return twMerge(clsx(inputs));
}

/** Format an ISO date as a localised short string. */
export function formatDate(iso: string | null | undefined, locale: string = "fr"): string {
  if (!iso) return "—";
  try {
    return new Intl.DateTimeFormat(locale, {
      year: "numeric",
      month: "short",
      day: "2-digit",
    }).format(new Date(iso));
  } catch {
    return iso;
  }
}

/** Format an ISO date as a localised datetime. */
export function formatDateTime(iso: string | null | undefined, locale: string = "fr"): string {
  if (!iso) return "—";
  try {
    return new Intl.DateTimeFormat(locale, {
      year: "numeric",
      month: "short",
      day: "2-digit",
      hour: "2-digit",
      minute: "2-digit",
    }).format(new Date(iso));
  } catch {
    return iso;
  }
}

/** Truncate a string with an ellipsis past a max length. */
export function truncate(s: string, max: number = 80): string {
  if (s.length <= max) return s;
  return s.slice(0, max - 1) + "…";
}

/** Build a stable initials string from a name (max 3 chars). */
export function initials(name: string | null | undefined): string {
  if (!name) return "??";
  return name
    .split(/[\s-]+/)
    .filter(Boolean)
    .slice(0, 3)
    .map((p) => p[0]?.toUpperCase() ?? "")
    .join("");
}

/** Sleep helper used in dev. */
export function sleep(ms: number): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, ms));
}
