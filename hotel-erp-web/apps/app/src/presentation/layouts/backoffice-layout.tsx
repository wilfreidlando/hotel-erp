"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { usePathname } from "next/navigation";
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
  const pathname = usePathname();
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

  if (!hydrated || !session) {
    return <PageSpinner label="Chargement de la session…" />;
  }

  const breadcrumbs = React.useMemo(() => {
    const map: Record<string, string> = {
      dashboard: "Tableau de bord",
      rooms: "Chambres",
      establishments: "Établissements",
      reservations: "Réservations",
      configuration: "Paramètres",
      subscription: "Abonnement",
      terminals: "Terminaux",
      pricing: "Tarification",
      billing: "Facturation",
      pos: "Point de vente",
      cash: "Caisse",
      inventory: "Stocks",
      purchasing: "Approvisionnements",
      services: "Services",
      login: "Connexion",
    };
    const parts = pathname.split("/").filter(Boolean);
    return [
      { label: "Tableau de bord", href: "/dashboard" },
      ...parts
        .map((p, i) => ({
          label: map[p] ?? p.charAt(0).toUpperCase() + p.slice(1),
          href: i === parts.length - 1 ? undefined : "/" + parts.slice(0, i + 1).join("/"),
        })),
    ];
  }, [pathname]);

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
          breadcrumbs={breadcrumbs}
          user={{
            name: session.user.name,
            email: session.user.email,
            role: "Direction",
          }}
          onSignOut={handleSignOut}
          beforeActions={<EstablishmentSwitcher />}
        />
        <main className="mx-auto max-w-7xl px-6 py-8 lg:px-10 lg:py-12">
          {children}
        </main>
      </div>
    </div>
  );
}
