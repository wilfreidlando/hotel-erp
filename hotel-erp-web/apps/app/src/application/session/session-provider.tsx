"use client";

import * as React from "react";
import {
  hydrateSession,
  persistSession,
  updateActiveEstablishment,
  clearPersistedSession,
  createApiClient,
  type Session,
  type LoginResponse,
} from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { clearRoutingCookie } from "@/application/auth/session-cookie";

/**
 * Synchronise le cookie de routage signé (ADR-0034) avec la session
 * localStorage. Best-effort : si l'appel échoue (réseau, etc.), la
 * session localStorage reste valide et les gardes client des shells
 * continuent de fonctionner comme avant cette ADR — le cookie n'est
 * qu'une barrière supplémentaire, pas la seule.
 *
 * Chantier 19 — S-É6 / M4-É13 : on passe également
 * `establishmentId` pour que le cookie porte le claim `eid`.
 * Le serveur le revérifie côté backend (cf. `app/api/session/route.ts`).
 */
async function syncRoutingCookie(
  token: string,
  establishmentId: string | null,
): Promise<void> {
  try {
    await fetch("/api/session", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ token, establishmentId }),
    });
  } catch {
    // best-effort — voir commentaire ci-dessus.
  }
}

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
  /** Switch the active establishment (multi-tenant owners). */
  setEstablishment: (establishmentId: string | null) => Promise<void>;
  /** Replace the current Session wholesale. Used by the self-service
   *  signup flow to persist the freshly-issued session without a
   *  follow-up login call. */
  setSession: (session: Session | null) => void;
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
      // Bug réel corrigé (Chantier 26) : `refreshSessionPermissions`
      // n'était appelée qu'à l'issue de `signIn()`, jamais après une
      // reprise de session existante (rechargement de page, nouvelle
      // navigation complète). Or `setSession()` ne persiste jamais en
      // storage — seul `persistSession()` (posé au login avec
      // `permissions: []`, avant que le premier appel `/auth/me` ait
      // eu le temps de répondre) écrit dans le localStorage chiffré.
      // Toute reprise de session hydratait donc un `permissions: []`
      // figé au tout premier instant du login, pour le reste de la
      // session — `usePermission`/`useHasPermission` (gating de
      // sidebar, actions plateforme) échouaient silencieusement en
      // fail-closed dès la moindre navigation complète après le
      // login. Reproduit et confirmé par capture réseau réelle :
      // `/auth/me` renvoie bien les permissions, mais jamais
      // reportées dans la session hydratée avant ce correctif.
      if (s) {
        void refreshSessionPermissions(s);
      }
    })();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const persistNew = React.useCallback(async (resp: LoginResponse): Promise<Session> => {
    // Pick the default establishment from the user payload. The
    // backend now eager-loads `user.establishments` and
    // `user.userRoles` on /auth/login, /auth/mfa/challenge and
    // /auth/refresh (since Sprint 6A). We pick the first active
    // establishment — the same rule the backend uses to default
    // the X-Establishment-Id header.
    const defaultEst = pickDefaultEstablishmentId(resp.data);
    const s = await persistSession({
      token: resp.meta.token,
      user: resp.data,
      ttlMs: resp.data.last_login_at
        ? // Sanctum default expiry (we don't have expires_at in meta) — refresh in 24h.
          24 * 60 * 60 * 1000
        : 24 * 60 * 60 * 1000,
      establishmentId: defaultEst,
      locale: resp.data.locale,
      // Étape 1 fondation rôles (chantier 17, 17 août 2026) :
      // permissions effectives non disponibles au login (LoginResponse
      // ne les porte pas). On commence avec un tableau vide — le
      // premier appel à `usePermission()` indiquant un bouton
      // critique déclenchera un rechargement via `me()` côté
      // `refreshSession()`. L'enveloppe `me()` retourne `permissions[]`
      // et `scope` depuis `PermissionChecker::effectivePermissions()`.
      permissions: [],
      scope: "establishment",
    });

    // Chantier 19 — S-É6 (audit 2026-08-21) : on doit poser le
    // cookie `mh_ctx` AVANT de mettre à jour `setSession(s)` —
    // sinon le `useEffect` de `LoginPage` qui dépend de `session`
    // déclenche `router.replace('/platform/dashboard')` avant que
    // la garde middleware n'ait vu le cookie, et l'utilisateur
    // atterrit sur `/login?next=/platform/dashboard` (cookie
    // absent → 302 vers `/login`). Le `await` garantit l'ordre :
    // 1) localStorage rempli, 2) cookie signé posé, 3) état React.
    await syncRoutingCookie(s.token, defaultEst);
    setSession(s);

    // Recharge asynchrone des permissions effectives depuis /auth/me.
    // best-effort : si l'appel échoue, l'app continue avec un
    // tableau vide (fail-closed — `usePermission()` retourne `false`
    // pour tout, ce qui est plus sûr que de permettre par défaut).
    void refreshSessionPermissions(s);

    return s;
  }, []);

  /**
   * Recharge les permissions effectives depuis `/auth/me` et met à
   * jour la session in-place. Best-effort : si l'appel échoue
   * (réseau, 401), la session garde ses permissions vides (fail-closed).
   */
  const refreshSessionPermissions = React.useCallback(
    async (current: Session): Promise<void> => {
      try {
        const client = createApiClient({ session: current });
        const resp = await client.auth.me();
        const data = resp.data;
        if (!("permissions" in data)) return;
        const next: Session = {
          ...current,
          permissions: data.permissions ?? [],
          scope: data.scope ?? "establishment",
        };
        setSession(next);
      } catch {
        // best-effort — la session garde un `permissions: []`.
      }
    },
    [],
  );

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
      await clearRoutingCookie();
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
    await clearRoutingCookie();
    setSession(null);
  }, [session]);

  const setEstablishment = React.useCallback(
    async (establishmentId: string | null) => {
      if (!session) return;
      const next = await updateActiveEstablishment(session, establishmentId);
      setSession(next);
      // Chantier 19 — S-É6 / M4-É13 : le claim `eid` du cookie de
      // routage doit suivre le contexte actif. Sans ce re-mint, un
      // basculement vers /dashboard depuis /group/dashboard
      // (bouton « Ouvrir ») frapperait la garde middleware avant
      // même le re-render et serait rejeté.
      await syncRoutingCookie(next.token, next.establishmentId);
    },
    [session],
  );

  const value = React.useMemo<SessionContextValue>(
    () => ({
      session,
      hydrated,
      signIn,
      verifyMfa,
      signOut,
      refresh,
      setEstablishment,
      setSession,
    }),
    [
      session,
      hydrated,
      signIn,
      verifyMfa,
      signOut,
      refresh,
      setEstablishment,
    ],
  );

  return <SessionContext.Provider value={value}>{children}</SessionContext.Provider>;
}

/**
 * Choose the default establishment the session should be bound to.
 *
 * Mirrors the backend's {@see \App\Domain\Identity\Actions\LoginAction::pickDefaultEstablishmentId}
 * so the client and the server pick the same establishment.
 *
 * Priority:
 *   1. First ACTIVE establishment in `user.establishments` (alphabetical).
 *   2. First establishment the user holds a non-revoked role on.
 *   3. First establishment at all (regardless of active flag).
 *   4. `null` for platform-only admins.
 */
function pickDefaultEstablishmentId(
  user: LoginResponse["data"],
): string | null {
  const list = (user.establishments ?? []).filter((e) => e.active !== false);
  if (list.length > 0 && list[0]) {
    return list[0].id;
  }
  const roles = user.roles ?? [];
  const viaRole = roles.find((r) => r.establishment_id && r.is_active);
  if (viaRole && viaRole.establishment_id) {
    return viaRole.establishment_id;
  }
  const any = (user.establishments ?? [])[0];
  return any ? any.id : null;
}
