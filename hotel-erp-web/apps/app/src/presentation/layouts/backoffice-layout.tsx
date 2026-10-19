"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { cn } from "@hotel-erp/utils";
import { Sidebar } from "./sidebar";
import { Topbar } from "./topbar";
import { EstablishmentSwitcher } from "./establishment-switcher";
import { GroupShortcut } from "./group-shortcut";
import { PageSpinner } from "@/presentation/primitives";
import { BrandProvider } from "@/application/branding/brand-provider";
import { useSessionContext } from "@/application/session/session-provider";
import { setActiveEstablishment } from "@hotel-erp/state";
import { ReverbProvider } from "@/application/realtime/reverb-provider";
import { NoEstablishmentNotice } from "./backoffice/no-establishment-notice";
import { hasNoActiveEstablishment } from "@hotel-erp/auth";
import { useT } from "@/i18n/i18n";

/**
 * Premium backoffice shell.
 *
 *  ┌─Sidebar─┬──── Topbar ────────────────────────────┐
 *  │        │ Brand · Breadcrumbs · Search · ...     │
 *  │        ├─────────────────────────────────────────┤
 *  │  NAV   │                                         │
 *  │        │           Page content                 │
 *  │        │                                         │
 *  └────────┴─────────────────────────────────────────┘
 *
 * The BrandProvider injects the tenant's charter (logo, colors,
 * display name) so every child page automatically renders the
 * correct identity — without each page having to fetch the brand.
 */
export function BackofficeLayout({ children }: { children: React.ReactNode }) {
  return (
    <BrandProvider>
      <ReverbProvider>
        <BackofficeShell>{children}</BackofficeShell>
      </ReverbProvider>
    </BrandProvider>
  );
}

function BackofficeShell({ children }: { children: React.ReactNode }) {
  const { session, hydrated, signOut } = useSessionContext();
  const router = useRouter();
  const [collapsed, setCollapsed] = React.useState(false);
  const [mobileNavOpen, setMobileNavOpen] = React.useState(false);
  const t = useT();

  React.useEffect(() => {
    if (hydrated && !session) {
      router.replace("/login");
    }
  }, [hydrated, session, router]);

  React.useEffect(() => {
    const id = session?.establishmentId ?? null;
    setActiveEstablishment(id);
  }, [session]);

  const handleSignOut = React.useCallback(async () => {
    await signOut();
    router.push("/login");
  }, [signOut, router]);

  // Écart trouvé le 9 août 2026 (session parcours-portails, front) :
  // ce hook vivait après le `return` anticipé ci-dessous. Au premier
  // rendu (session présente), il s'exécutait ; après déconnexion
  // (session devient null), le rendu s'arrêtait avant de l'atteindre
  // — nombre de hooks différent d'un rendu à l'autre, ce que React
  // interdit (« Rendered fewer hooks than expected »). L'erreur
  // faisait planter `BackofficeShell` au moment précis de la
  // déconnexion, avant que `router.push("/login")` ait pu aboutir :
  // le bouton semblait ne rien faire. Remonté avant le retour
  // anticipé pour respecter les Rules of Hooks.

  if (!hydrated || !session) {
    return <PageSpinner label={t("backoffice.loading")} />;
  }

  // Écart F3 (audit portal-access-frontend 2026-08-21) : un cookie
  // de routage périmé peut poser `eid` sans que `user.establishments`
  // ne le justifie — la session locale est valide mais l'utilisateur
  // n'a aucun rattachement. On n'affiche pas l'UI back-office vide :
  // un encart explique la situation et propose une sortie propre
  // (portail groupe / plateforme selon les rôles, déconnexion).
  // Cf. A18 « l'utilisateur acteur de son contexte » — pas de vue
  // back-office sans établissement actif. Logique centralisée dans
  // `hasNoActiveEstablishment` (`@hotel-erp/auth`) pour rester
  // testable sans React.
  if (hasNoActiveEstablishment(session)) {
    return (
      <NoEstablishmentNotice
        user={{ name: session.user.name, email: session.user.email }}
        hasGroupRole={!!session.user.group_id}
        isPlatformAdmin={!!session.user.is_platform_admin}
        onSignOut={handleSignOut}
      />
    );
  }

  return (
    <div className="flex min-h-screen bg-canvas-subtle">
      <Sidebar
        collapsed={collapsed}
        onToggle={() => setCollapsed((v) => !v)}
        user={{ name: session.user.name, email: session.user.email }}
        onSignOut={handleSignOut}
        mobileOpen={mobileNavOpen}
        onCloseMobile={() => setMobileNavOpen(false)}
      />

      <div className="flex min-h-screen flex-1 flex-col transition-[padding] duration-300 ease-elegant">
        <Topbar
          user={{
            name: session.user.name,
            email: session.user.email,
            role: "Direction",
          }}
          onSignOut={handleSignOut}
          beforeActions={
            <>
              <EstablishmentSwitcher />
              <GroupShortcut />
            </>
          }
          onOpenMobileNav={() => setMobileNavOpen(true)}
        />
        <main className="flex-1 px-6 py-8 lg:px-8">
          {children}
        </main>
      </div>
    </div>
  );
}
