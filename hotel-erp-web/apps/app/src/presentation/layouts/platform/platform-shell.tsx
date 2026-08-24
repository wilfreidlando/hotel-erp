"use client";

import * as React from "react";
import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { Bell, Search, ChevronRight, Sparkles, Menu } from "lucide-react";
import { useQuery } from "@tanstack/react-query";
import { cn } from "@hotel-erp/utils";
import { createApiClient } from "@hotel-erp/auth";
import { queryKeys } from "@hotel-erp/query";
import { useSessionContext } from "@/application/session/session-provider";
import { PlatformSidebar } from "./platform-sidebar";
import { PageSpinner } from "@/presentation/primitives";
import { ProfileMenu } from "@/presentation/layouts/topbar";
import { AssistantDrawer } from "@/presentation/layouts/assistant-drawer";

/**
 * SA-É2 (SA-10) — file de validation des établissements. Interrogée
 * ici (topbar) ET dans `PlatformSidebar` (badge de nav) : deux
 * consommateurs du même compte, react-query dédoublonne la requête.
 */
function usePendingValidationCount(enabled: boolean): number {
  const { session } = useSessionContext();
  const count = useQuery({
    enabled: enabled && !!session,
    refetchInterval: 30_000,
    queryKey: queryKeys.platformEstablishmentValidation.pending(),
    queryFn: async (): Promise<number> => {
      if (!session) return 0;
      const client = createApiClient({ session });
      const res = await client.platform.listPendingValidationEstablishments();
      return res.data.length;
    },
  });
  return count.data ?? 0;
}

export interface PlatformTopbarProps {
  breadcrumbs?: { label: string; href?: string }[];
  searchPlaceholder?: string;
}

/**
 * Platform Admin top bar — gold-accented SaaS console identity.
 *
 * Auth gate: only `is_platform_admin` users can reach the platform
 * shell. Non-admin authenticated users get redirected to /dashboard
 * (their tenant space).
 */
export function PlatformShell({
  children,
  breadcrumbs,
}: {
  children: React.ReactNode;
  breadcrumbs?: { label: string; href?: string }[];
}) {
  const router = useRouter();
  const { session, hydrated, signOut } = useSessionContext();
  const [collapsed, setCollapsed] = React.useState(false);
  const [mobileNavOpen, setMobileNavOpen] = React.useState(false);
  const [search, setSearch] = React.useState("");
  const [assistantOpen, setAssistantOpen] = React.useState(false);
  const pendingValidationCount = usePendingValidationCount(hydrated && !!session);

  React.useEffect(() => {
    if (hydrated && !session) {
      router.replace("/login");
      return;
    }
    if (hydrated && session && !session.user.is_platform_admin) {
      router.replace("/dashboard");
    }
  }, [hydrated, session, router]);

  if (!hydrated || !session) {
    return <PageSpinner label="Chargement de l'espace plateforme…" />;
  }
  if (!session.user.is_platform_admin) {
    return (
      <div className="flex min-h-screen items-center justify-center p-6 text-sm text-ink-500">
        Accès refusé — espace réservé aux administrateurs de la plateforme.
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-canvas-subtle">
      <PlatformSidebar
        collapsed={collapsed}
        onToggle={() => setCollapsed((v) => !v)}
        user={{ name: session.user.name, email: session.user.email }}
        pendingValidationCount={pendingValidationCount}
        onSignOut={async () => {
          await signOut();
          router.push("/login");
        }}
        mobileOpen={mobileNavOpen}
        onCloseMobile={() => setMobileNavOpen(false)}
      />

      <div
        className={cn(
          "transition-[padding] duration-300 ease-elegant",
          collapsed ? "md:pl-[68px]" : "md:pl-64",
        )}
      >
        <header className="sticky top-0 z-20 flex h-16 items-center gap-4 border-b border-line bg-paper-raised/90 px-6 backdrop-blur-md">
          {/* Le fil d'Ariane vit dans PageHeader, au niveau du contenu
              de page — pas dans la barre d'en-tête globale. `breadcrumbs`
              reste accepté pour compatibilité avec les pages appelantes,
              mais n'est plus rendu ici. */}
          <button
            type="button"
            onClick={() => setMobileNavOpen(true)}
            aria-label="Ouvrir le menu de navigation"
            title="Menu"
            className="-ml-2 inline-flex h-9 w-9 items-center justify-center rounded-md text-ink-500 transition-colors hover:bg-canvas-subtle hover:text-ink-900 md:hidden"
          >
            <Menu className="h-5 w-5" />
          </button>
          {/* Search */}
          <div className="hidden flex-1 max-w-md md:block">
            <label className="relative block">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
              <input
                type="search"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Rechercher un groupe, un plan, une facture…"
                className="h-9 w-full rounded-md border border-ink-200 bg-canvas pl-9 pr-3 text-sm placeholder:text-ink-400 transition-all focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20"
              />
            </label>
          </div>

          <div className="ml-auto flex items-center gap-1">
            <IconButton label="Assistant" onClick={() => setAssistantOpen(true)}>
              <Sparkles className="h-4 w-4" />
            </IconButton>
            <a
              href="/platform/establishments/pending-validation"
              aria-label="File de validation des établissements"
              title={
                pendingValidationCount > 0
                  ? `${pendingValidationCount} établissement(s) en attente de validation`
                  : "Aucun établissement en attente de validation"
              }
              className="relative inline-flex h-9 items-center justify-center rounded-md px-3 text-ink-500 transition-colors hover:bg-canvas-subtle hover:text-ink-900"
            >
              <Bell className="h-4 w-4" />
              {pendingValidationCount > 0 && (
                <span
                  className="absolute -right-0.5 -top-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-ruby-600 px-1 text-[10px] font-semibold leading-none text-white ring-2 ring-canvas"
                  aria-hidden
                >
                  {pendingValidationCount > 99 ? "99+" : pendingValidationCount}
                </span>
              )}
            </a>
            <ProfileMenu
              user={{ name: session.user.name, email: session.user.email, role: "Plateforme" }}
              onSignOut={async () => {
                await signOut();
                router.push("/login");
              }}
            />
          </div>
        </header>

        <main className="px-6 py-8 lg:px-8">{children}</main>
      </div>

      <AssistantDrawer open={assistantOpen} onClose={() => setAssistantOpen(false)} />
    </div>
  );
}

function IconButton({
  children,
  label,
  onClick,
}: {
  children: React.ReactNode;
  label: string;
  onClick?: () => void;
}) {
  return (
    <button
      type="button"
      onClick={onClick}
      aria-label={label}
      title={label}
      className="relative inline-flex h-9 items-center justify-center rounded-md px-3 text-ink-500 transition-colors hover:bg-canvas-subtle hover:text-ink-900"
    >
      {children}
    </button>
  );
}
