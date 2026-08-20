/**
 * Server-side session helper — used par les Server Components pour
 * savoir si le visiteur est déjà connecté, sans attendre l'hydratation
 * client (ADR-0034).
 *
 * Décode et vérifie le cookie de routage signé (`mh_ctx`, même
 * primitive que `middleware.ts`) — aucun appel réseau.
 *
 * Auparavant (avant ADR-0034), cette fonction forwardait les cookies
 * entrants vers `${proto}://${host}/api/v1/auth/me` : cette URL cible
 * l'hôte de l'app Next elle-même, qui n'expose pas cette route (l'API
 * tourne sur un domaine séparé, cf. `docker-compose.yml`) — l'appel
 * échouait donc systématiquement, comme documenté dans
 * `app/platform/layout.tsx` et `app/group/layout.tsx`.
 *
 * Le cookie de routage ne porte que des claims minimales (P12 — pas de
 * 4ᵉ copie de la logique d'identité complète) : pas de nom, pas
 * d'email, pas de liste d'établissements. Un appelant qui a besoin de
 * l'identité complète doit passer par le contexte client
 * (`useSessionContext()`), pas par ce helper serveur.
 */
import { cookies } from "next/headers";
import { verifyRoutingCookie, SESSION_COOKIE_NAME } from "./session-cookie";

export interface ServerSession {
  isPlatformAdmin: boolean;
  groupId: string | null;
  userId: string;
  /**
   * Établissement actif, ou null si la session ne porte pas de
   * contexte d'exploitation. Source : claim `eid` du cookie
   * `mh_ctx`, posé côté serveur après revérification du
   * rattachement (`app/api/session/route.ts`). Chantier 19 — S-É6.
   */
  establishmentId: string | null;
}

export async function getSession(): Promise<ServerSession | null> {
  const cookieStore = await cookies();
  const claims = await verifyRoutingCookie(cookieStore.get(SESSION_COOKIE_NAME)?.value);
  if (!claims) return null;
  return {
    isPlatformAdmin: claims.pa,
    groupId: claims.gid,
    userId: claims.uid,
    establishmentId: claims.eid,
  };
}
