"use client";

import * as React from "react";
import {
  hydrateSession,
  persistSession,
  clearPersistedSession,
  createApiClient,
  type Session,
  type LoginResponse,
} from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";

export interface SessionContextValue {
  session: Session | null;
  hydrated: boolean;
  /** Sign in with email + password. Returns the result so the form can
   *  branch on the MFA challenge (ApiError.status === 202). */
  signIn: (
    email: string,
    password: string,
    locale?: string,
  ) => Promise<LoginResult>;
  /** Complete MFA challenge after a 202 from signIn. */
  verifyMfa: (challengeToken: string, code: string) => Promise<LoginResult>;
  signOut: () => Promise<void>;
  /** Refresh the current token (called automatically on 401). */
  refresh: () => Promise<void>;
}

export type LoginResult =
  | { kind: "ok"; session: Session }
  | { kind: "mfa_required"; challengeToken: string; expiresIn: number };

const SessionContext = React.createContext<SessionContextValue | null>(null);

export function useSessionContext(): SessionContextValue {
  const ctx = React.useContext(SessionContext);
  if (!ctx) throw new Error("useSessionContext must be used inside <SessionProvider>");
  return ctx;
}

export function SessionProvider({ children }: { children: React.ReactNode }) {
  const [session, setSession] = React.useState<Session | null>(null);
  const [hydrated, setHydrated] = React.useState(false);

  React.useEffect(() => {
    void (async () => {
      const s = await hydrateSession();
      setSession(s);
      setHydrated(true);
    })();
  }, []);

  const persistNew = React.useCallback(async (resp: LoginResponse): Promise<Session> => {
    const s = await persistSession({
      token: resp.meta.token,
      user: resp.data,
      ttlMs: resp.data.last_login_at
        ? // Sanctum default expiry (we don't have expires_at in meta) — refresh in 24h.
          24 * 60 * 60 * 1000
        : 24 * 60 * 60 * 1000,
      locale: resp.data.locale,
    });
    setSession(s);
    return s;
  }, []);

  const signIn = React.useCallback(
    async (email: string, password: string, locale?: string): Promise<LoginResult> => {
      const client = createApiClient({ session: null });
      try {
        const resp = await client.auth.login({ email, password, locale });
        const s = await persistNew(resp);
        return { kind: "ok", session: s };
      } catch (err) {
        // MFA branch — backend returned 202 with a challenge envelope.
        if (err instanceof ApiError && err.status === 202) {
          const body = err.body as
            | { data?: { challenge_token?: string; expires_in?: number } }
            | null;
          const token = body?.data?.challenge_token;
          const expiresIn = body?.data?.expires_in ?? 300;
          if (!token) throw err;
          return { kind: "mfa_required", challengeToken: token, expiresIn };
        }
        throw err;
      }
    },
    [persistNew],
  );

  const verifyMfa = React.useCallback(
    async (challengeToken: string, code: string): Promise<LoginResult> => {
      const client = createApiClient({ session: null });
      const resp = await client.auth.mfaChallenge({ challenge_token: challengeToken, code });
      const s = await persistNew(resp);
      return { kind: "ok", session: s };
    },
    [persistNew],
  );

  const refresh = React.useCallback(async () => {
    if (!session) return;
    const client = createApiClient({ session });
    try {
      const resp = await client.auth.refresh();
      await persistNew(resp);
    } catch {
      // refresh failed — wipe session.
      await clearPersistedSession();
      setSession(null);
    }
  }, [session, persistNew]);

  const signOut = React.useCallback(async () => {
    if (session) {
      try {
        const client = createApiClient({ session });
        await client.auth.logout();
      } catch {
        // best-effort
      }
    }
    await clearPersistedSession();
    setSession(null);
  }, [session]);

  const value = React.useMemo<SessionContextValue>(
    () => ({ session, hydrated, signIn, verifyMfa, signOut, refresh }),
    [session, hydrated, signIn, verifyMfa, signOut, refresh],
  );

  return <SessionContext.Provider value={value}>{children}</SessionContext.Provider>;
}
