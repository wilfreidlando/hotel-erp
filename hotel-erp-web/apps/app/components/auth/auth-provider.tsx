/**
 * Auth context — browser-side session for the Hotel ERP app.
 *
 * Why a context (vs. a bare token in localStorage):
 * - components can react to login / logout transitions
 * - a single source of truth for the current `User`
 * - the `(backoffice)` layout can guard against unauthenticated access
 *   and bounce the user to /login
 *
 * MFA is handled in the login page (not here) — this module only stores
 * the final authenticated session.
 */

"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { getApiClient, ApiError, setAuthToken, getAuthToken, readStoredUser, writeStoredUser } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import type { AuthSession, User } from "@hotel-erp/domain-types";

export interface AuthContextValue {
  /** Authenticated user (null when not signed in). */
  user: User | null;
  /** True until the initial stored session is re-hydrated from storage. */
  isLoading: boolean;
  /** Convenience flag. */
  isAuthenticated: boolean;
  /** Persist a session — call after a successful login or MFA challenge. */
  setSession: (session: AuthSession) => void;
  /** Clear the session — call on logout. */
  clearSession: () => Promise<void>;
}

const AuthContext = React.createContext<AuthContextValue | null>(null);

export function useAuth(): AuthContextValue {
  const ctx = React.useContext(AuthContext);
  if (!ctx) {
    throw new Error("useAuth must be used inside <AuthProvider>");
  }
  return ctx;
}

export interface AuthProviderProps {
  children: React.ReactNode;
}

/**
 * Provides auth state to the React tree.
 *
 * - On mount, reads the stored token + user from localStorage.
 * - When a token is present, attempts a `/auth/me` to validate it and
 *   fetch the fresh user.
 * - Exposes `setSession` / `clearSession` for login/logout flows.
 */
export function AuthProvider({ children }: AuthProviderProps) {
  const router = useRouter();
  const qc = useQueryClient();
  const [hydrated, setHydrated] = React.useState(false);
  const [storedUser, setStoredUser] = React.useState<User | null>(null);

  // Hydrate from localStorage exactly once on mount.
  React.useEffect(() => {
    setStoredUser(readStoredUser<User>());
    setHydrated(true);
  }, []);

  // Validate the token by calling /auth/me. Skipped when no token.
  const token = React.useMemo(() => getAuthToken(), [hydrated]);
  const meQuery = useQuery({
    queryKey: queryKeys.auth.me,
    queryFn: async () => {
      const client = getApiClient();
      const res = await client.me();
      return res.data;
    },
    enabled: !!token && hydrated,
    staleTime: 5 * 60_000,
    retry: (failureCount, error) => {
      // Don't retry on 401/403 — the token is dead.
      if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
        return false;
      }
      return failureCount < 1;
    },
  });

  // When /auth/me returns 401, drop the session.
  React.useEffect(() => {
    if (meQuery.error instanceof ApiError && meQuery.error.status === 401) {
      setAuthToken(null);
      writeStoredUser(null);
      setStoredUser(null);
    }
  }, [meQuery.error]);

  // The current user = server-confirmed > stored snapshot.
  const user = meQuery.data ?? (token ? storedUser : null);

  const setSession = React.useCallback(
    (session: AuthSession) => {
      setAuthToken(session.token);
      writeStoredUser(session.user);
      setStoredUser(session.user);
      // Prime the cache so /auth/me doesn't refetch on next render.
      qc.setQueryData(queryKeys.auth.me, session.user);
    },
    [qc],
  );

  const clearSession = React.useCallback(async () => {
    try {
      const client = getApiClient();
      await client.logout();
    } catch {
      // best-effort — we drop the local session regardless
    }
    setAuthToken(null);
    writeStoredUser(null);
    setStoredUser(null);
    qc.removeQueries({ queryKey: queryKeys.auth.me });
    qc.clear();
  }, [qc]);

  // Convenience auto-redirect on logout is intentionally not done here
  // — the logout button owns the navigation.
  void router;

  const value = React.useMemo<AuthContextValue>(
    () => ({
      user: user ?? null,
      isLoading: !hydrated || (!!token && meQuery.isLoading),
      isAuthenticated: !!user,
      setSession,
      clearSession,
    }),
    [user, hydrated, token, meQuery.isLoading, setSession, clearSession],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}
