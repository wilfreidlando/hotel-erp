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
