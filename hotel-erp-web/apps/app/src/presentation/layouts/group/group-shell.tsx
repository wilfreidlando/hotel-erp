"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { GroupSidebar } from "./group-sidebar";
import { PageSpinner } from "@/presentation/primitives";
import { useSessionContext } from "@/application/session/session-provider";
import { LanguageSwitcher } from "@/i18n/language-switcher";
import { useT } from "@/i18n/i18n";

/**
 * Group portal shell (siège client).
 *
 * Comparaison rapide avec `PlatformShell` :
 *   - pas de `BrandProvider` ni de `ReverbProvider` ni de
 *     `RepositoryProvider` — la surface groupe n'a pas de cache local,
 *     pas de notifications temps-réel, pas d'identité de marque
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
      />

      <div
        className="transition-[padding] duration-300 ease-elegant"
        style={{ paddingLeft: collapsed ? 68 : 256 }}
      >
        <header className="sticky top-0 z-20 flex h-16 items-center gap-4 border-b border-ink-100 bg-canvas/80 px-6 backdrop-blur-md">
          <nav aria-label="Fil d'Ariane" className="flex min-w-0 items-center gap-1.5">
            <span className="text-sm font-medium text-ink-900">
              {t("group.dashboard.kicker")}
            </span>
          </nav>

          <div className="ml-auto flex items-center gap-1">
            <LanguageSwitcher />
            <button
              type="button"
              onClick={async () => {
                await signOut();
                router.push("/login");
              }}
              className="ml-2 inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium text-ink-600 hover:bg-canvas-subtle hover:text-ink-900"
            >
              {t("auth.signOut")}
            </button>
          </div>
        </header>

        <main className="mx-auto max-w-7xl px-6 py-8 lg:px-10 lg:py-12">{children}</main>
      </div>
    </div>
  );
}