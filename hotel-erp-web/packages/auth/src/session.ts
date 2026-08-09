import type { User } from "@hotel-erp/domain-types";

export const DEFAULT_SESSION_TTL_MS = 24 * 60 * 60 * 1000;
export const SESSION_REFRESH_MARGIN_MS = 60 * 1000;

export interface Session {
  token: string;
  expiresAt: number;
  user: User;
  /** Active establishment — bound to the X-Establishment-Id header. */
  establishmentId: string | null;
  /** Active group — bound to the X-Group-Id header. Distinct from
   *  `establishmentId`: a user can sit in a group without acting
   *  on any of its establishments. See ADR-0031 (structural
   *  separation of the three portals). */
  groupId: string | null;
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
  /** Defaults to the user's `group_id` (already resolved by the
   *  backend via `User::groupContextId()`). Pass `null` to bind
   *  a non-group session explicitly. */
  groupId?: string | null;
  locale?: string;
}): Session {
  return {
    token: args.token,
    expiresAt: Date.now() + (args.ttlMs ?? DEFAULT_SESSION_TTL_MS),
    user: args.user,
    establishmentId: args.establishmentId ?? null,
    groupId:
      args.groupId !== undefined
        ? args.groupId
        : (args.user.group_id !== undefined ? args.user.group_id : null),
    locale: args.locale ?? "fr",
  };
}
