"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { Hotel } from "lucide-react";
import { Sidebar } from "./sidebar";
import { Topbar } from "./topbar";
import { EstablishmentSwitcher } from "./establishment-switcher";
import { PageSpinner } from "@/presentation/primitives";
import { useSessionContext } from "@/application/session/session-provider";
import { setActiveEstablishment } from "@hotel-erp/state";

/**
 * Premium backoffice shell.
 *
 *  ┌─Sidebar─┬──── Topbar ────────────────────────────┐
 *  │        │ Breadcrumbs · Search · Lang · ...     │
 *  │        ├─────────────────────────────────────────┤
 *  │  NAV   │                                         │
 *  │        │           Page content                 │
 *  │        │                                         │
 *  └────────┴─────────────────────────────────────────┘
 */
export function BackofficeLayout({ children }: { children: React.ReactNode }) {
  const { session, hydrated, signOut } = useSessionContext();
  const router = useRouter();
  const pathname = usePathname();
  const [collapsed, setCollapsed] = React.useState(false);

  React.useEffect(() => {
    if (hydrated && !session) {
      router.replace("/login");
    }
  }, [hydrated, session, router]);

  // Push the active establishment id into the state store + HttpClient header.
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

  // Build breadcrumbs from the current pathname.
  const breadcrumbs = React.useMemo(() => {
    const map: Record<string, string> = {
      dashboard: "Tableau de bord",
      rooms: "Chambres",
      establishments: "Établissements",
      reservations: "Réservations",
      configuration: "Configuration",
      subscription: "Abonnement",
      terminals: "Terminaux",
      pricing: "Tarification",
      billing: "Facturation",
      pos: "Restaurant / Bar",
      services: "Services",
      login: "Connexion",
    };
    const parts = pathname.split("/").filter(Boolean);
    return [
      { label: "Maison", href: "/dashboard" },
      ...parts.map((p, i) => ({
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
