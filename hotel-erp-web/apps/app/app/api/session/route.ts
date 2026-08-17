/**
 * Route Handler — mint / efface le cookie de routage signé (ADR-0034).
 *
 * POST : reçoit le token bearer fraîchement obtenu au login. Ne fait
 * JAMAIS confiance à des claims envoyées par le client — revérifie le
 * token auprès du backend (`GET /auth/me`) et construit le cookie à
 * partir de la réponse serveur, seule source autorisée (P12).
 *
 * DELETE : efface le cookie à la déconnexion.
 *
 * Runtime Node (pas Edge) : c'est le seul endroit qui parle au backend
 * pour cette vérification ; `middleware.ts` ne fait ensuite que lire et
 * vérifier la signature, sans jamais rappeler le backend.
 */

import { NextResponse, type NextRequest } from "next/server";
import { HotelErpClient } from "@hotel-erp/api-client";
import { signRoutingClaims, SESSION_COOKIE_NAME, type RoutingClaims } from "@/application/auth/session-cookie";

const ROUTING_COOKIE_TTL_SECONDS = 24 * 60 * 60; // aligné sur DEFAULT_SESSION_TTL_MS de @hotel-erp/auth

export async function POST(request: NextRequest): Promise<NextResponse> {
  let body: { token?: unknown };
  try {
    body = await request.json();
  } catch {
    return NextResponse.json({ error: "invalid_body" }, { status: 400 });
  }

  const token = typeof body.token === "string" ? body.token : null;
  if (!token) {
    return NextResponse.json({ error: "token_required" }, { status: 400 });
  }

  const client = new HotelErpClient({ token });
  const me = await client.auth.me().catch(() => null);
  if (!me?.data) {
    return NextResponse.json({ error: "invalid_token" }, { status: 401 });
  }

  const claims: RoutingClaims = {
    uid: me.data.id,
    pa: me.data.is_platform_admin,
    gid: me.data.group_id ?? null,
    exp: Math.floor(Date.now() / 1000) + ROUTING_COOKIE_TTL_SECONDS,
  };
  const cookieValue = await signRoutingClaims(claims);

  const response = NextResponse.json({ ok: true });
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
  response.cookies.delete(SESSION_COOKIE_NAME);
  return response;
}
