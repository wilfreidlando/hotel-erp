"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { Search, Sparkles, Bell, Menu } from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { queryKeys } from "@hotel-erp/query";
import { GroupSidebar } from "./group-sidebar";
import { PageSpinner } from "@/presentation/primitives";
import { useSessionContext } from "@/application/session/session-provider";
import { LanguageSwitcher } from "@/i18n/language-switcher";
import { useT } from "@/i18n/i18n";
import { ProfileMenu } from "@/presentation/layouts/topbar";
import { AssistantDrawer } from "@/presentation/layouts/assistant-drawer";

/** ADR-0035 — badge de notifications groupe (validation/refus d'établissement). */
function GroupNotificationBell() {
  const { session } = useSessionContext();
  const t = useT();
  const count = useQuery({
    enabled: !!session,
    refetchInterval: 30_000,
    queryKey: queryKeys.groupNotifications.unreadCount(),
    queryFn: async (): Promise<number> => {
      if (!session) return 0;
      const client = createApiClient({ session });
      const res = await client.groupNotifications.unreadCount();
      return res.data?.count ?? 0;
    },
  });
  const unread = count.data ?? 0;
  return (
    <a
      href="/group/notifications"
      aria-label={t("group.nav.notifications")}
      title={unread > 0 ? t("group.notifications.bell.unread", { count: unread }) : t("group.nav.notifications")}
      className="relative inline-flex h-9 w-9 items-center justify-center rounded-md text-ink-500 transition-colors hover:bg-canvas-subtle hover:text-ink-900"
    >
      <Bell className="h-4 w-4" />
      {unread > 0 && (
        <span
          className="absolute -right-0.5 -top-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-ruby-600 px-1 text-[10px] font-semibold leading-none text-white ring-2 ring-canvas"
          aria-hidden
        >
          {unread > 99 ? "99+" : unread}
        </span>
      )}
    </a>
  );
}

/**
 * Group portal shell (siège client).
 *
 * Comparaison rapide avec `PlatformShell` :
 *   - pas de `BrandProvider` ni de `ReverbProvider` ni de
 *     `RepositoryProvider` — la surface groupe n'a pas de cache local,
 *     pas de notifications temps-réel (ADR-0035 : canal
 *     `group_notifications`, badge par sondage 30 s comme le
 *     backoffice établissement — pas de push Reverb), pas d'identité de marque
 *     (cf. niveau-groupe §3 — « ce que le groupe n'a pas ») ;
 *   - garde **double** : on exige `session.user.group_id !== null`,
 *     sinon on redirige vers `/dashboard` (établissement actif) — cf.
 *     A18 « pas de vue fusionnée inter-périmètres » ;
 *   - pas d'`EstablishmentSwitcher` (un rôle groupe n'agit pas sur
 *     l'exploitation d'un hôtel).
 */
export function GroupShell({ children }: { children: React.ReactNode }) {
  const router = useRouter();
  const { session, hydrated, signOut } = useSessionContext();
  const [collapsed, setCollapsed] = React.useState(false);
  const [mobileNavOpen, setMobileNavOpen] = React.useState(false);
  const [search, setSearch] = React.useState("");
  const [assistantOpen, setAssistantOpen] = React.useState(false);
  const t = useT();

  React.useEffect(() => {
    if (hydrated && !session) {
      router.replace("/login");
      return;
    }
    // Garde fine : si l'utilisateur n'a pas de rattachement groupe actif,
    // on le renvoie vers le portail établissement. Cela correspond à
    // A18 : « un utilisateur qui a deux rattachements sait à tout
    // moment dans lequel il travaille ».
    if (hydrated && session && !session.user.group_id) {
      router.replace("/dashboard");
    }
  }, [hydrated, session, router]);

  if (!hydrated || !session) {
    return <PageSpinner label={t("group.dashboard.loading")} />;
  }
  if (!session.user.group_id) {
    // Garde redondante côté client (le serveur a déjà redirigé dans
    // la plupart des cas via la layout gate) — on affiche un état
    // stable plutôt qu'un écran vide pendant la redirection.
    return (
      <div className="flex min-h-screen items-center justify-center p-6 text-sm text-ink-500">
        {t("group.dashboard.noGroup.description")}
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-canvas-subtle">
      <GroupSidebar
        collapsed={collapsed}
        onToggle={() => setCollapsed((v) => !v)}
        user={{ name: session.user.name, email: session.user.email }}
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
          <button
            type="button"
            onClick={() => setMobileNavOpen(true)}
            aria-label="Ouvrir le menu de navigation"
            title="Menu"
            className="-ml-2 inline-flex h-9 w-9 items-center justify-center rounded-md text-ink-500 transition-colors hover:bg-canvas-subtle hover:text-ink-900 md:hidden"
          >
            <Menu className="h-5 w-5" />
          </button>
          <nav aria-label="Fil d'Ariane" className="flex min-w-0 items-center gap-1.5">
            <span className="text-sm font-medium text-ink-900">
              {t("group.dashboard.kicker")}
            </span>
          </nav>

          <div className="ml-6 hidden flex-1 max-w-md md:block">
            <label className="relative block">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
              <input
                type="search"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Rechercher un établissement, une marque…"
                className="h-9 w-full rounded-md border border-ink-200 bg-canvas pl-9 pr-3 text-sm placeholder:text-ink-400 transition-all focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20"
              />
            </label>
          </div>

          <div className="ml-auto flex items-center gap-1">
            <LanguageSwitcher />
            <button
              type="button"
              onClick={() => setAssistantOpen(true)}
              aria-label="Assistant"
              title="Assistant"
              className="inline-flex h-9 items-center justify-center rounded-md px-3 text-ink-500 transition-colors hover:bg-canvas-subtle hover:text-ink-900"
            >
              <Sparkles className="h-4 w-4" />
            </button>
            <GroupNotificationBell />
            <ProfileMenu
              user={{ name: session.user.name, email: session.user.email, role: t("group.shell.roleLabel") }}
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