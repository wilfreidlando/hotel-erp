import type { User } from "@hotel-erp/domain-types";

export const DEFAULT_SESSION_TTL_MS = 24 * 60 * 60 * 1000;
export const SESSION_REFRESH_MARGIN_MS = 60 * 1000;

export interface Session {
  token: string;
  expiresAt: number;
  user: User;
  establishmentId: string | null;
  locale: string;
}

export function isExpired(s: Session, now: number = Date.now()): boolean {
  return s.expiresAt <= now;
}

export function shouldRefresh(s: Session, now: number = Date.now()): boolean {
  return s.expiresAt - now <= SESSION_REFRESH_MARGIN_MS;
}

export function buildSession(args: {
  token: string;
  user: User;
  ttlMs?: number;
  establishmentId?: string | null;
  locale?: string;
}): Session {
  return {
    token: args.token,
    expiresAt: Date.now() + (args.ttlMs ?? DEFAULT_SESSION_TTL_MS),
    user: args.user,
    establishmentId: args.establishmentId ?? null,
    locale: args.locale ?? "fr",
  };
}
