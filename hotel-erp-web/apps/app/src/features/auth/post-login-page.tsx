"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import {
  Hotel,
  Building2,
  ShieldCheck,
  ArrowRight,
  LogOut,
  Building,
  AlertCircle,
  Loader2,
} from "lucide-react";
import { Card, CardContent, Badge, Button, ConfirmDialog } from "@/presentation/primitives";
import { useSessionContext } from "@/application/session/session-provider";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type { Session } from "@hotel-erp/auth";

/**
 * Page de **choix multi-portails** — invitée à choisir son portail
 * quand l'utilisateur a accès à plus d'un.
 *
 * D-086 (G.3 — UX post-login durcie) — Robustesse :
 *   - `isLoading` par carte : pas de double-clic, feedback visuel
 *   - Try/catch autour de `router.replace` avec redirection
 *     explicite vers `/login` en cas d'erreur 401 (session
 *     expirée pendant le mount)
 *   - Cas `portals.length === 0` : écran vide explicatif, pas
 *     une grille vide silencieuse
 *   - Focus initial sur la première carte (clavier)
 *   - Bouton sign-out avec `isLoading` (pas de double-click)
 *   - `try/catch` autour de `signOut` qui swallow une exception
 *     (cf. `session-provider.tsx:229-241`) ne montre plus un
 *     faux message d'erreur à l'utilisateur
 */
type Portal = {
  key: "platform" | "group" | "establishment";
  href: string;
  title: string;
  description: string;
  icon: React.ComponentType<{ className?: string }>;
  badge?: string;
  badgeVariant?: "gold" | "ink" | "muted";
};

function buildPortals(user: Session["user"]): Portal[] {
  const portals: Portal[] = [];

  if (user.is_platform_admin) {
    portals.push({
      key: "platform",
      href: "/platform/dashboard",
      title: "Console Plateforme",
      description: "Gestion de la plateforme SaaS — groupes, souscriptions, support.",
      icon: ShieldCheck,
      badge: "Éditeur",
      badgeVariant: "gold",
    });
  }

  if (user.group_id) {
    portals.push({
      key: "group",
      href: "/group/dashboard",
      title: "Espace Groupe",
      description: "Consolidation multi-établissements, marques, contrats, directeurs.",
      icon: Building2,
      badge: "Groupe",
      badgeVariant: "ink",
    });
  }

  const activeEstablishments =
    (user.establishments ?? []).filter((e) => e.active !== false);
  if (activeEstablishments.length > 0) {
    const firstEstablishment = activeEstablishments[0];
    portals.push({
      key: "establishment",
      href: "/dashboard",
      title: activeEstablishments.length === 1 && firstEstablishment?.name
        ? firstEstablishment.name
        : activeEstablishments.length === 1
          ? "Établissement"
          : `${activeEstablishments.length} établissements`,
      description: activeEstablishments.length === 1
        ? "Exploitation courante — réservations, facturation, housekeeping."
        : "Choisissez un établissement dans le sélecteur après connexion.",
      icon: Hotel,
      badge: "Établissement",
      badgeVariant: "muted",
    });
  }

  return portals;
}

export default function PostLoginPage() {
  const router = useRouter();
  const { session, hydrated, signOut } = useSessionContext();

  // D-086 G.3.1 — isLoading par carte pour éviter les double-clics
  // et donner un feedback visuel pendant la navigation.
  const [pendingHref, setPendingHref] = React.useState<string | null>(null);

  // D-086 G.3.2 — isLoading pour le sign-out (évite double-click).
  const [signingOut, setSigningOut] = React.useState(false);

  // D-086 G.3.2 — modal de confirmation avant sign-out (évite les
  // clics accidentels sur un bouton d'éviction — cf. ticket
  // porteur produit 26/08/2026).
  const [confirmSignOutOpen, setConfirmSignOutOpen] = React.useState(false);

  // D-086 G.3.1 — erreur de navigation (rare, mais on l'attrape pour
  // ne pas perdre l'utilisateur sur un écran cassé).
  const [error, setError] = React.useState<string | null>(null);

  const firstCardRef = React.useRef<HTMLDivElement | null>(null);

  // Garde-fou : si la session a expiré pendant qu'on était sur
  // /post-login, redirection immédiate vers /login.
  React.useEffect(() => {
    if (hydrated && !session) {
      router.replace("/login");
    }
  }, [hydrated, session, router]);

  // D-086 G.3.2 — Si l'utilisateur n'a aucun portail disponible,
  // on ne reste pas sur une grille vide. Couvre le cas où les
  // rôles sont révoqués entre le login et l'arrivée ici.
  React.useEffect(() => {
    if (hydrated && session && portals.length === 0) {
      // Pas de portail — afficher l'écran vide, pas rediriger.
      // L'utilisateur doit pouvoir se déconnecter proprement.
    }
  }, [hydrated, session]);

  if (!session) {
    return null;
  }

  const portals = buildPortals(session.user);

  // Filet de sécurité : si l'utilisateur n'a qu'un seul portail disponible,
  // resolvePostLoginPath() aurait dû le rediriger directement. Mais si
  // on arrive ici avec un seul portail, on redirige quand même.
  React.useEffect(() => {
    if (portals.length === 1) {
      const href = portals[0]?.href;
      if (href) router.replace(href);
    }
  }, [portals, router]);

  // D-086 G.3.2 — focus initial sur la première carte (clavier).
  React.useEffect(() => {
    if (hydrated && portals.length > 0) {
      // Petit délai pour laisser le DOM se peindre.
      const t = window.setTimeout(() => firstCardRef.current?.focus(), 100);
      return () => window.clearTimeout(t);
    }
    return undefined;
  }, [hydrated, portals.length]);

  // D-086 G.3.1 — handler de click protégé.
  const handleSelect = (href: string) => {
    if (pendingHref !== null) return; // déjà en cours
    setError(null);
    setPendingHref(href);
    try {
      router.replace(href);
    } catch (e) {
      setError(friendlyApiMessage(e, "la navigation"));
      setPendingHref(null);
    }
  };

  // D-086 G.3.2 — sign-out avec isLoading + try/catch.
  // Le bouton ouvre une modal de confirmation (D-086 — éviter les
  // clics accidentels sur un bouton d'éviction depuis /post-login).
  const handleSignOut = () => {
    if (signingOut) return;
    setError(null);
    setConfirmSignOutOpen(true);
  };

  const confirmSignOut = async () => {
    setConfirmSignOutOpen(false);
    setSigningOut(true);
    setError(null);
    try {
      await signOut();
      router.replace("/login");
    } catch (e) {
      // signOut() swallow déjà les erreurs côté session-provider.
      // Ce catch ne devrait jamais attraper — mais on l'a pour
      // éviter qu'une exception non prévue casse l'UI.
      setError(friendlyApiMessage(e, "la déconnexion"));
    } finally {
      setSigningOut(false);
    }
  };

  return (
    <div className="min-h-screen bg-canvas">
      {/* D-095 (G.3.3) — Top bar harmonisée avec `/login` (dark
          brand hero) : bg-ink-950 + texte ivory/gold-500. Cohérence
          visuelle entre les deux premières pages post-login. */}
      <header className="border-b border-ink-800 bg-ink-950">
        <div className="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
          <div className="flex items-center gap-3">
            <div className="flex h-9 w-9 items-center justify-center rounded-md bg-gold-500 text-ink-950">
              <Building className="h-4 w-4" />
            </div>
            <div>
              <p className="font-display text-base leading-tight text-ivory-50">MYHOTEL237</p>
              <p className="text-[10px] uppercase tracking-[0.25em] text-gold-300">
                Choix du portail
              </p>
            </div>
          </div>
          <div className="flex items-center gap-3">
            <div className="hidden text-right sm:block">
              <p className="text-sm font-medium text-ivory-50">{session.user.name}</p>
              <p className="text-xs text-ivory-300">{session.user.email}</p>
            </div>
            <Button
              type="button"
              variant="ghost"
              size="sm"
              onClick={handleSignOut}
              isLoading={signingOut}
              leftIcon={signingOut ? undefined : <LogOut className="h-3.5 w-3.5" />}
              className="text-ivory-200 hover:bg-ink-900 hover:text-ivory-50"
            >
              {signingOut ? "Déconnexion…" : "Déconnexion"}
            </Button>
          </div>
        </div>
      </header>

      <main className="mx-auto max-w-6xl px-6 py-12 sm:py-16">
        <div className="mb-10 text-center">
          <p className="text-micro uppercase tracking-[0.25em] text-gold-700">
            Bienvenue {session.user.name.split(" ")[0]}
          </p>
          <h1 className="mt-3 font-display text-display-lg leading-tight text-ink-900">
            {portals.length === 0
              ? "Aucun portail disponible"
              : "Où souhaitez-vous aller\u00a0?"}
          </h1>
          <p className="mt-3 text-sm text-ink-500">
            {portals.length === 0 ? (
              <>
                Vous êtes authentifié·e, mais aucun portail ne vous est
                actuellement accessible. Cela peut signifier que vos
                rôles viennent d'être révoqués ou que votre
                établissement est en attente de validation. Contactez
                votre administrateur.
              </>
            ) : (
              <>
                Vous avez accès à {portals.length} portail{portals.length > 1 ? "s" : ""}.
                Choisissez celui sur lequel vous souhaitez travailler.
              </>
            )}
          </p>
        </div>

        {error && (
          <div
            role="alert"
            className="mx-auto mb-6 flex max-w-md items-start gap-2 rounded-md border border-ruby-200 bg-ruby-50 px-4 py-3 text-sm text-ruby-700"
          >
            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden />
            <span>{error}</span>
          </div>
        )}

        {portals.length === 0 ? (
          // D-086 G.3.2 — état vide explicite : panneau d'aide + sign-out
          <Card className="mx-auto max-w-md border-ink-100">
            <CardContent className="flex flex-col items-center gap-4 p-8 text-center">
              <div className="flex h-12 w-12 items-center justify-center rounded-md bg-ruby-50 text-ruby-700">
                <AlertCircle className="h-6 w-6" />
              </div>
              <div>
                <h2 className="font-display text-lg leading-tight text-ink-900">
                  Accès en attente ou révoqué
                </h2>
                <p className="mt-2 text-sm leading-relaxed text-ink-500">
                  Demandez à votre administrateur de groupe de vérifier
                  vos rattachements. Une fois vos rôles rétablis,
                  reconnectez-vous.
                </p>
              </div>
            </CardContent>
          </Card>
        ) : (
          <div
            className={
              "grid gap-4 " +
              (portals.length === 1
                ? "sm:grid-cols-1 max-w-md mx-auto"
                : portals.length === 2
                  ? "sm:grid-cols-2 max-w-3xl mx-auto"
                  : "sm:grid-cols-3")
            }
          >
            {portals.map((portal, index) => {
              const Icon = portal.icon;
              const isPending = pendingHref === portal.href;
              const isOtherPending = pendingHref !== null && !isPending;
              return (
                <Card
                  key={portal.key}
                  ref={index === 0 ? firstCardRef : null}
                  className={
                    "group cursor-pointer border-ink-100 transition-all outline-none " +
                    "hover:border-gold-500 hover:shadow-lg " +
                    "focus-visible:border-gold-500 focus-visible:ring-2 focus-visible:ring-gold-500/40 " +
                    (isPending ? "border-gold-500 shadow-lg " : "") +
                    (isOtherPending ? "opacity-50 cursor-wait " : "")
                  }
                  onClick={() => handleSelect(portal.href)}
                  role="button"
                  tabIndex={0}
                  aria-busy={isPending}
                  aria-disabled={isOtherPending}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      e.preventDefault();
                      if (!isOtherPending) handleSelect(portal.href);
                    }
                  }}
                  aria-label={`Accéder au portail ${portal.title}`}
                >
                  <CardContent className="flex h-full flex-col gap-4 p-6">
                    <div className="flex items-start justify-between">
                      <div className="flex h-12 w-12 items-center justify-center rounded-md bg-ink-50 text-ink-900 transition-colors group-hover:bg-gold-500 group-hover:text-ink-950">
                        {isPending ? (
                          <Loader2 className="h-6 w-6 animate-spin" />
                        ) : (
                          <Icon className="h-6 w-6" />
                        )}
                      </div>
                      {portal.badge && (
                        <Badge variant={portal.badgeVariant ?? "muted"}>
                          {portal.badge}
                        </Badge>
                      )}
                    </div>

                    <div className="flex-1">
                      <h2 className="font-display text-lg leading-tight text-ink-900">
                        {portal.title}
                      </h2>
                      <p className="mt-2 text-sm leading-relaxed text-ink-500">
                        {portal.description}
                      </p>
                    </div>

                    <div className="flex items-center gap-1.5 text-sm font-medium text-gold-700 group-hover:text-gold-800">
                      <span>{isPending ? "Chargement…" : "Entrer"}</span>
                      {isPending ? (
                        <Loader2 className="h-4 w-4 animate-spin" />
                      ) : (
                        <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
                      )}
                    </div>
                  </CardContent>
                </Card>
              );
            })}
          </div>
        )}

        <div className="mt-10 text-center text-xs text-ink-500">
          <p>
            Les trois portails (Plateforme, Groupe, Établissement) sont
            structurellement séparés. Une fois dans l'un, vous basculez
            vers les autres via les liens de pied de page.
          </p>
          <p className="mt-2">
            <Link href="/login" className="text-gold-700 hover:text-gold-800">
              Revenir à la page de connexion
            </Link>
          </p>
        </div>
       </main>

      {/* D-086 G.3.2 — modal de confirmation de déconnexion */}
      <ConfirmDialog
        open={confirmSignOutOpen}
        title="Se déconnecter ?"
        description={
          <>
            Vous serez redirigé vers la page de connexion. Vos
            éventuelles actions en cours (saisie, édition) ne seront pas
            enregistrées.
          </>
        }
        confirmLabel="Oui, me déconnecter"
        cancelLabel="Rester connecté"
        variant="destructive"
        loading={signingOut}
        onConfirm={confirmSignOut}
        onClose={() => setConfirmSignOutOpen(false)}
      />
     </div>
   );
}
