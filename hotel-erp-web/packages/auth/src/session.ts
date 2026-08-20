import type { User } from "@hotel-erp/domain-types";

export const DEFAULT_SESSION_TTL_MS = 24 * 60 * 60 * 1000;
export const SESSION_REFRESH_MARGIN_MS = 60 * 1000;

/**
 * Périmètre RBAC courant de la session.
 *
 * - `platform` — utilisateur `is_platform_admin` (cf. User colonne héritage).
 * - `group` — rattachement à un groupe, périmètre = `group_id`.
 * - `establishment` — rattachement à un établissement, périmètre = `establishment_id`.
 *
 * L'enum backend `RoleScope` (PHP) est la source de vérité. Le front
 * ne fait que refléter la valeur reçue dans `me()`.
 */
export type SessionScope = "platform" | "group" | "establishment";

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
  /**
   * Étape 1 fondation rôles (chantier 17, 17 août 2026) :
   * permissions effectives du contexte courant, telles que résolues
   * par `PermissionChecker::effectivePermissions()` côté backend.
   * Source : `GET /auth/me` (envelope `meta.permissions`).
   * Stables tant qu'aucun rôle / override n'est modifié — invalidé
   * par `PermissionChecker::invalidate()` côté backend.
   *
   * Utilisation front : `usePermission(slug)` retourne `true` si
   * `slug` est dans ce tableau. Pas de round-trip serveur par
   * changement d'écran.
   */
  permissions: string[];
  /** Périmètre effectif de la session (cf. `RoleScope` côté backend). */
  scope: SessionScope;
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
  /** Permissions effectives (overridées par `me()`). */
  permissions?: string[];
  /** Périmètre RBAC courant. */
  scope?: SessionScope;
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
    permissions: args.permissions ?? [],
    scope: args.scope ?? "establishment",
  };
}

/**
 * Hook de commodité : teste si un slug de permission est dans les
 * permissions effectives de la session courante. Équivalent front
 * de `User::can()` côté Laravel.
 *
 * Règle : **fail-closed**. Si la session n'a pas de permissions
 * chargées (par exemple login en cours), retourne `false` plutôt
 * que `true` — un bouton ne s'affiche jamais par défaut.
 */
export function hasPermission(session: Session | null | undefined, slug: string): boolean {
  if (!session?.permissions) return false;
  return session.permissions.includes(slug);
}
