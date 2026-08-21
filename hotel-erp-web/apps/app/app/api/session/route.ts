/**
 * Route Handler — mint / efface le cookie de routage signé (ADR-0034).
 *
 * POST : reçoit le token bearer fraîchement obtenu au login (ou le
 *        jeton courant lors d'un `setEstablishment()`). Ne fait JAMAIS
 *        confiance à des claims envoyées par le client — revérifie le
 *        token auprès du backend (`GET /auth/me`) et construit le cookie
 *        à partir de la réponse serveur, seule source autorisée (P12).
 *
 *        Le client peut optionnellement envoyer `establishmentId` —
 *        jamais utilisé tel quel, mais revérifié : le serveur le passe
 *        en `X-Establishment-Id` à `/auth/me`. Si `/auth/me` répond OK
 *        avec ce header, le claim `eid` du cookie prend cette valeur.
 *        Sinon, le claim est `null`. Pas de chemin de confiance qui
 *        accepterait une valeur non vérifiée — un attaquant ne peut pas
 *        faire poser un `eid` sans détenir un token valide **et**
 *        rattaché à l'établissement demandé.
 *
 * DELETE : efface le cookie à la déconnexion.
 *
 * Runtime Node (pas Edge) : c'est le seul endroit qui parle au backend
 * pour cette vérification ; `middleware.ts` ne fait ensuite
 * que lire et vérifier la signature, sans jamais rappeler le backend.
 */

import { NextResponse, type NextRequest } from "next/server";
import { HotelErpClient } from "@hotel-erp/api-client";
import { signRoutingClaims, SESSION_COOKIE_NAME, type RoutingClaims } from "@/application/auth/session-cookie";

const ROUTING_COOKIE_TTL_SECONDS = 24 * 60 * 60; // aligné sur DEFAULT_SESSION_TTL_MS de @hotel-erp/auth

const UUID_REGEX = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

export async function POST(request: NextRequest): Promise<NextResponse> {
  let body: { token?: unknown; establishmentId?: unknown };
  try {
    body = await request.json();
  } catch {
    return NextResponse.json({ error: "invalid_body" }, { status: 400 });
  }

  const token = typeof body.token === "string" ? body.token : null;
  if (!token) {
    return NextResponse.json({ error: "token_required" }, { status: 400 });
  }

  // Chantier 19 — S-É6 / M4-É13 : on accepte un `establishmentId`
  // candidat, mais on ne le pose dans le cookie qu'après l'avoir
  // fait valider par le backend (cf. bloc `client.auth.me({...})`
  // ci-dessous). Format UUID strict : tout autre format est
  // ignoré silencieusement.
  const candidateEid =
    typeof body.establishmentId === "string" && UUID_REGEX.test(body.establishmentId)
      ? body.establishmentId
      : null;

  // Construction du client avec le header X-Establishment-Id si on a
  // un candidat. Si le backend refuse ce rattachement
  // (ScopeToCurrentEstablishment → 400/403), on retombe sur un
  // appel sans header pour obtenir au moins uid/pa/gid.
  const extraHeaders: Record<string, string> = {};
  if (candidateEid !== null) {
    extraHeaders["X-Establishment-Id"] = candidateEid;
  }
  // `baseUrl` serveur distinct de `NEXT_PUBLIC_API_BASE_URL` :
  // le Route Handler tourne dans le conteneur web, où `localhost:8000`
  // ne résout pas vers l'API (le localhost du conteneur = lui-même).
  // `INTERNAL_API_BASE_URL` est la valeur côté serveur — résolue
  // via `extra_hosts: ["host.docker.internal:host-gateway"]` côté
  // docker-compose.local.yml (Linux). Repli sur
  // `NEXT_PUBLIC_API_BASE_URL` pour la compatibilité ascendante.
  // Cf. docs/operations/environment-variables.md, `INTERNAL_API_BASE_URL`.
  const internalBaseUrl =
    process.env.INTERNAL_API_BASE_URL ?? process.env.NEXT_PUBLIC_API_BASE_URL;
  const client = new HotelErpClient({
    token,
    extraHeaders,
    baseUrl: internalBaseUrl,
  });
  const me = await client.auth.me().catch(() => null);
  if (!me?.data) {
    return NextResponse.json({ error: "invalid_token" }, { status: 401 });
  }

  // Le `perimeter_id` retourné par `/auth/me` correspond à
  // l'établissement résolu côté serveur. S'il est non null, le
  // rattachement est valide : le claim `eid` du cookie peut le
  // porter. Sinon (utilisateur sans établissement, ou contexte
  // groupe seul), `eid` reste null — ce qui enclenche la garde
  // S-É6 au niveau middleware.
  const perimeterId =
    typeof (me.data as { perimeter_id?: unknown }).perimeter_id === "string"
      ? (me.data as { perimeter_id: string }).perimeter_id
      : null;

  const claims: RoutingClaims = {
    uid: me.data.id,
    pa: me.data.is_platform_admin,
    gid: me.data.group_id ?? null,
    eid: perimeterId,
    exp: Math.floor(Date.now() / 1000) + ROUTING_COOKIE_TTL_SECONDS,
  };
  const cookieValue = await signRoutingClaims(claims);

  const response = NextResponse.json({ ok: true, eid: perimeterId });
  response.cookies.set(SESSION_COOKIE_NAME, cookieValue, {
    httpOnly: true,
    secure: process.env.NODE_ENV === "production",
    sameSite: "lax",
    path: "/",
    maxAge: ROUTING_COOKIE_TTL_SECONDS,
  });
  return response;
}

export async function DELETE(): Promise<NextResponse> {
  const response = NextResponse.json({ ok: true });
  response.cookies.set(SESSION_COOKIE_NAME, "", {
    httpOnly: true,
    secure: process.env.NODE_ENV === "production",
    sameSite: "lax",
    path: "/",
    maxAge: 0,
  });
  return response;
}