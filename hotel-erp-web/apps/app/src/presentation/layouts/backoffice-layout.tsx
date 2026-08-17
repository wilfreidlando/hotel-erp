"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { Sidebar } from "./sidebar";
import { Topbar } from "./topbar";
import { EstablishmentSwitcher } from "./establishment-switcher";
import { PageSpinner } from "@/presentation/primitives";
import { BrandProvider } from "@/application/branding/brand-provider";
import { useSessionContext } from "@/application/session/session-provider";
import { setActiveEstablishment } from "@hotel-erp/state";
import { ReverbProvider } from "@/application/realtime/reverb-provider";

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
    return <PageSpinner label="Chargement de la session…" />;
  }

  return (
    <div className="min-h-screen bg-canvas-subtle">
      <Sidebar
        collapsed={collapsed}
        onToggle={() => setCollapsed((v) => !v)}
        user={{ name: session.user.name, email: session.user.email }}
        onSignOut={handleSignOut}
      />

      <div
        className="transition-[padding] duration-300 ease-elegant"
        style={{ paddingLeft: collapsed ? 68 : 256 }}
      >
        <Topbar
          user={{
            name: session.user.name,
            email: session.user.email,
            role: "Direction",
          }}
          onSignOut={handleSignOut}
          beforeActions={<EstablishmentSwitcher />}
        />
        <main className="px-6 py-8 lg:px-8">
          {children}
        </main>
      </div>
    </div>
  );
}
