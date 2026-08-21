/**
 * Cookie de routage signé — ADR-0034.
 *
 * Ne transporte JAMAIS le token bearer ni de donnée d'identité au-delà
 * de ce qui sert à décider quel portail un visiteur peut atteindre. Le
 * jeton porteur reste exclusivement en localStorage (`@hotel-erp/auth`)
 * et sert seul à authentifier les appels API.
 *
 * Web Crypto (`crypto.subtle`) plutôt que `node:crypto` : ce module est
 * importé à la fois par un Route Handler (runtime Node) et par
 * `middleware.ts` (runtime Edge) — Web Crypto est le seul dénominateur
 * commun aux deux.
 */

export const SESSION_COOKIE_NAME = "mh_ctx";

export interface RoutingClaims {
  /** User.id — jamais utilisé pour une décision d'autorisation ici, juste traçable. */
  uid: string;
  /** is_platform_admin */
  pa: boolean;
  /** group_id, ou null */
  gid: string | null;
  /**
   * Établissement actif, ou null si la session ne porte pas de
   * contexte d'exploitation. Source : `Session.establishmentId`
   * (localStorage), transmise par `POST /api/session` à chaque
   * connexion et à chaque `setEstablishment()`.
   *
   * Chantier 19 — S-É6 / M4-É13 (20 août 2026) : ce champ existe
   * désormais parce que la garde de routage doit pouvoir distinguer
   * une session « groupe seul » (gid set, eid null) — qui n'a
   * aucun droit d'exploitation établissement — d'une session
   * « groupe + établissement » (gid et eid set) — qui peut
   * naviguer dans l'établissement ciblé depuis le portail groupe
   * (cf. `app/group/dashboard/page.tsx`, bouton « Ouvrir »).
   */
  eid: string | null;
  /** Expiration, epoch secondes. */
  exp: number;
}

// Note de cadrage — le commentaire précédent affirmait que la
// détermination de l'établissement actif exigerait une 4ᵉ copie de
// la règle de sélection. Le Chantier 19 lève cette hypothèse : la
// règle de résolution reste **uniquement** dans
// `session-provider.tsx::pickDefaultEstablishmentId()` et dans
// `setEstablishment()` — c'est l'endroit où vit la décision
// utilisateur (« sur quel établissement je veux travailler »), pas
// dans le cookie. Le cookie ne porte que la **valeur** choisie.
// Conséquence : aucune copie supplémentaire de la logique n'est
// introduite. La garde middleware n'a plus qu'à vérifier la
// présence du claim.

function getSecret(): string {
  const secret = process.env.SESSION_COOKIE_SECRET;
  if (!secret) {
    throw new Error(
      "SESSION_COOKIE_SECRET manquant — voir docs/operations/environment-variables.md (ADR-0034).",
    );
  }
  return secret;
}

function toBase64Url(bytes: Uint8Array): string {
  let binary = "";
  for (const byte of bytes) binary += String.fromCharCode(byte);
  return btoa(binary).replace(/\+/g, "-").replace(/\//g, "_").replace(/=+$/, "");
}

function fromBase64Url(value: string): Uint8Array {
  const padded = value.replace(/-/g, "+").replace(/_/g, "/") + "=".repeat((4 - (value.length % 4)) % 4);
  const binary = atob(padded);
  const bytes = new Uint8Array(binary.length);
  for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
  return bytes;
}

async function importHmacKey(secret: string): Promise<CryptoKey> {
  return crypto.subtle.importKey(
    "raw",
    new TextEncoder().encode(secret),
    { name: "HMAC", hash: "SHA-256" },
    false,
    ["sign", "verify"],
  );
}

/** Émet la valeur du cookie : `<payload base64url>.<signature base64url>`. */
export async function signRoutingClaims(claims: RoutingClaims): Promise<string> {
  const payload = toBase64Url(new TextEncoder().encode(JSON.stringify(claims)));
  const key = await importHmacKey(getSecret());
  const signature = await crypto.subtle.sign("HMAC", key, new TextEncoder().encode(payload));
  return `${payload}.${toBase64Url(new Uint8Array(signature))}`;
}

/**
 * Vérifie la signature et l'expiration. Retourne `null` sur tout défaut
 * (absent, malformé, signature invalide, expiré) — jamais d'exception :
 * un cookie invalide doit se traiter exactement comme son absence.
 */
export async function verifyRoutingCookie(value: string | undefined | null): Promise<RoutingClaims | null> {
  if (!value) return null;
  const [payload, signature] = value.split(".");
  if (!payload || !signature) return null;
  try {
    const key = await importHmacKey(getSecret());
    const valid = await crypto.subtle.verify(
      "HMAC",
      key,
      // Cast : TS 5.7+ type `Uint8Array` construit à la main comme
      // `Uint8Array<ArrayBufferLike>`, plus étroit que `BufferSource`
      // qu'exige `crypto.subtle` — même octets, juste une étiquette de
      // type trop stricte de lib.dom.d.ts.
      fromBase64Url(signature) as BufferSource,
      new TextEncoder().encode(payload),
    );
    if (!valid) return null;
    const claims = JSON.parse(new TextDecoder().decode(fromBase64Url(payload))) as RoutingClaims;
    if (typeof claims.exp !== "number" || claims.exp * 1000 < Date.now()) return null;
    return claims;
  } catch {
    return null;
  }
}

/**
 * Efface le cookie de routage côté navigateur. Sans effet sur les
 * cookies `HttpOnly` (le navigateur interdit leur modification via
 * `document.cookie`) — c'est volontaire : la pose est `httpOnly: true`
 * pour bloquer la lecture par script, et la seule voie de
 * suppression est alors la réponse serveur `Set-Cookie: ...; Max-Age=0`.
 *
 * Cet appel existe pour deux raisons :
 *   1. defense-in-depth — si la sécurité `HttpOnly` était abaissée un
 *      jour, la suppression locale fonctionnerait sans changement de
 *      code ;
 *   2. trace d'intention en revue — le code montre qu'on a pensé à
 *      purger localement, distinctement du chemin serveur.
 *
 * No-op si `document` n'existe pas (rendu serveur, tests Node) ou si
 * l'écriture jette (cookiejar verrouillé, etc.).
 */
export function clearRoutingCookieLocally(): void {
  if (typeof document === "undefined") return;
  try {
    document.cookie = `${SESSION_COOKIE_NAME}=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/`;
  } catch {
    // best-effort — voir docstring.
  }
}

/**
 * Efface le cookie de routage à la déconnexion. Compose un essai
 * local (`clearRoutingCookieLocally`, sans effet sur HttpOnly) avec
 * un appel best-effort à `DELETE /api/session`, qui répond par
 * `Set-Cookie: mh_ctx=; Max-Age=0` — seule voie pour invalider un
 * cookie `HttpOnly`.
 *
 * Sur échec réseau, le cookie survit jusqu'à son expiration (24 h).
 * La session `localStorage` a déjà été vidée par l'appelant
 * (`clearPersistedSession`) — les gardes des shells
 * (`BackofficeShell`, `GroupShell`, `PlatformShell`) forcent une
 * redirection vers `/login`, et `signIn` re-mint toujours le cookie
 * via `syncRoutingCookie` : les claims de l'utilisateur précédent
 * ne peuvent pas survivre à la connexion suivante.
 *
 * Audit frontend 2026-08-21 §7.9 (F9) — ferme la vulnérabilité
 * « poste partagé » par defense-in-depth : on tente le clear local
 * en premier, puis le clear serveur en best-effort.
 */
export async function clearRoutingCookie(): Promise<void> {
  clearRoutingCookieLocally();
  try {
    await fetch("/api/session", { method: "DELETE" });
  } catch {
    // best-effort — voir docstring.
  }
}
