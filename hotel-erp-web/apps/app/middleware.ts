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
  // Une session sans claim groupe ni plateforme n'a pas de portail
  // d'accueil — l'utilisateur doit re-s'authentifier.
  return "/login";
}

/**
 * Une route est dite « d'exploitation établissement » (back-office
 * ou terminal) si elle n'est pas sous `/platform/*`, ni sous
 * `/group/*`, ni un chemin public, ni un asset.
 *
 * Le matcher Next (`config.matcher`) exclut déjà `api/` et les
 * fichiers statiques — toute URL qui atteint ce middleware est
 * soit un chemin public, soit une route d'application. Le partage
 * `PUBLIC_PATHS` est conservé pour `/login` etc., qui partagent
 * l'enveloppe `(auth)` non segmentée.
 */
function isEstablishmentScopedPath(pathname: string): boolean {
  if (pathname.startsWith("/platform")) return false;
  if (pathname.startsWith("/group")) return false;
  if (PUBLIC_PATHS.has(pathname)) return false;
  return true;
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

  // Chantier 19 — S-É6 / M4-É13 (20 août 2026) : symétrique de la
  // garde plateforme/groupe. Une session portant uniquement un
  // contexte groupe (claim `eid` absent) ne doit pas pouvoir
  // atteindre les routes d'exploitation établissement (back-office
  // et terminal) — c'est exactement la violation documentée pour
  // M4-É13 / S-É6. Sans cette garde, un responsable de groupe
  // atteignait `/dashboard` en un clic via le bouton « Ouvrir » du
  // tableau de bord groupe, sans détenir d'habilitation
  // d'exploitation sur l'établissement.
  //
  // Redirection vers `/group/dashboard?denied=establishment-required`
  // — pas un blocage brutal. La page reconnaît le paramètre `denied`
  // et affiche un encart explicatif (« vous naviguiez vers
  // l'exploitation d'un établissement sur lequel vous n'avez pas
  // d'habilitation ») plutôt qu'un simple redirect silencieux. Cf.
  // `app/group/dashboard/page.tsx` pour le rendu de ce bandeau.
  if (isEstablishmentScopedPath(pathname) && !claims.eid) {
    const target = new URL("/group/dashboard", request.url);
    target.searchParams.set("denied", "establishment-required");
    target.searchParams.set("from", pathname);
    return NextResponse.redirect(target);
  }

  return NextResponse.next();
}

export const config = {
  // Exclut les assets statiques et les routes API (dont /api/session
  // lui-même) — tout le reste passe par le garde ci-dessus.
  matcher: ["/((?!_next/static|_next/image|favicon.ico|api/|.*\\..*).*)"],
};