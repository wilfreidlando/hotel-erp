"use client";

import * as React from "react";
import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { Bell, Search, ChevronRight, LogOut, Sun, Moon } from "lucide-react";
import { useSessionContext } from "@/application/session/session-provider";
import { PlatformSidebar } from "./platform-sidebar";
import { PageSpinner } from "@/presentation/primitives";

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
  const pathname = usePathname();
  const { session, hydrated, signOut } = useSessionContext();
  const [collapsed, setCollapsed] = React.useState(false);
  const [search, setSearch] = React.useState("");
  const [theme, setTheme] = React.useState<"light" | "dark">("light");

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
          {/* Breadcrumbs */}
          <nav aria-label="Fil d'Ariane" className="flex min-w-0 items-center gap-1.5">
            {(breadcrumbs && breadcrumbs.length > 0
              ? breadcrumbs
              : [{ label: "Console Plateforme" }]
            ).map((c, i, arr) => (
              <React.Fragment key={`${c.label}-${i}`}>
                {i > 0 && <ChevronRight className="h-3.5 w-3.5 text-ink-300" aria-hidden />}
                {c.href ? (
                  <Link href={c.href} className="text-sm text-ink-600 hover:text-ink-900">
                    {c.label}
                  </Link>
                ) : (
                  <span className="text-sm font-medium text-ink-900">{c.label}</span>
                )}
              </React.Fragment>
            ))}
          </nav>

          {/* Search */}
          <div className="ml-6 hidden flex-1 max-w-md md:block">
            <label className="relative block">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
              <input
                type="search"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Rechercher un tenant, un plan, une facture…"
                className="h-9 w-full rounded-md border border-ink-200 bg-canvas pl-9 pr-3 text-sm placeholder:text-ink-400 transition-all focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20"
              />
            </label>
          </div>

          <div className="ml-auto flex items-center gap-1">
            <IconButton label="Notifications">
              <Bell className="h-4 w-4" />
              <span className="absolute right-1.5 top-1.5 h-1.5 w-1.5 rounded-full bg-ruby-500 ring-2 ring-canvas" aria-hidden />
            </IconButton>
            <IconButton
              onClick={() => {
                const next = theme === "light" ? "dark" : "light";
                setTheme(next);
                if (typeof document !== "undefined") {
                  document.documentElement.classList.toggle("dark", next === "dark");
                }
              }}
              label={theme === "light" ? "Mode sombre" : "Mode clair"}
            >
              {theme === "light" ? <Moon className="h-4 w-4" /> : <Sun className="h-4 w-4" />}
            </IconButton>
            <button
              type="button"
              onClick={async () => {
                await signOut();
                router.push("/login");
              }}
              className="ml-2 inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium text-ink-600 hover:bg-canvas-subtle hover:text-ink-900"
            >
              <LogOut className="h-3.5 w-3.5" />
              Sortie
            </button>
          </div>
        </header>

        <main className="mx-auto max-w-7xl px-6 py-8 lg:px-10 lg:py-12">{children}</main>
      </div>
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
