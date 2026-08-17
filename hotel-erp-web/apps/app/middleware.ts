/**
 * Middleware Edge — cloisonnement des portails avant tout rendu
 * (ADR-0034, P5, P14).
 *
 * Ne fait que lire et vérifier la signature du cookie de routage
 * (`mh_ctx`, émis par `POST /api/session`) — aucun appel réseau au
 * backend ici, `crypto.subtle` uniquement (runtime Edge).
 *
 * Ne tranche que l'appartenance au portail. Ne fait ni RBAC ni
 * permission applicative (P4) — voir ADR-0034 §6.
 */

import { NextResponse, type NextRequest } from "next/server";
import { verifyRoutingCookie, SESSION_COOKIE_NAME, type RoutingClaims } from "@/application/auth/session-cookie";

const PUBLIC_PATHS = new Set(["/", "/login", "/signup", "/onboarding", "/status"]);

function homeFor(claims: RoutingClaims): string {
  if (claims.pa) return "/platform/dashboard";
  if (claims.gid) return "/group/dashboard";
  return "/dashboard";
}

export async function middleware(request: NextRequest): Promise<NextResponse> {
  const { pathname } = request.nextUrl;

  if (PUBLIC_PATHS.has(pathname)) {
    return NextResponse.next();
  }

  const cookie = request.cookies.get(SESSION_COOKIE_NAME)?.value;
  const claims = await verifyRoutingCookie(cookie);

  if (!claims) {
    const loginUrl = new URL("/login", request.url);
    loginUrl.searchParams.set("next", pathname);
    return NextResponse.redirect(loginUrl);
  }

  if (pathname.startsWith("/platform") && !claims.pa) {
    return NextResponse.redirect(new URL(homeFor(claims), request.url));
  }

  if (pathname.startsWith("/group") && !claims.gid) {
    return NextResponse.redirect(new URL(homeFor(claims), request.url));
  }

  return NextResponse.next();
}

export const config = {
  // Exclut les assets statiques et les routes API (dont /api/session
  // lui-même) — tout le reste passe par le garde ci-dessus.
  matcher: ["/((?!_next/static|_next/image|favicon.ico|api/|.*\\..*).*)"],
};
