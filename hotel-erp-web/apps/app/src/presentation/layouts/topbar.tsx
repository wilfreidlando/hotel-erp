"use client";

import * as React from "react";
import { Bell, Search, ChevronRight, Globe, Sun, Moon } from "lucide-react";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { cn } from "@hotel-erp/utils";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import { useEstablishmentStore } from "@hotel-erp/state";
import { useReverbChannel } from "@/application/realtime/reverb-provider";
import { queryKeys } from "@hotel-erp/query";
import type { NotificationDTO } from "@hotel-erp/api-client/modules/notifications";

export interface TopbarProps {
  breadcrumbs?: { label: string; href?: string }[];
  user?: { name: string; email: string; role?: string } | null;
  onSignOut?: () => void;
  /** Optional override for the search placeholder. */
  searchPlaceholder?: string;
  /** Optional content to render between the breadcrumbs/search and the
   *  right-aligned actions (e.g. an EstablishmentSwitcher). */
  beforeActions?: React.ReactNode;
}

/**
 * Premium topbar — global search, notifications, language, theme, user.
 *
 * Sticky, glass surface, gold-tinted search ring on focus.
 */
export function Topbar({ breadcrumbs, user, onSignOut, searchPlaceholder, beforeActions }: TopbarProps) {
  const [theme, setTheme] = React.useState<"light" | "dark">("light");
  const [search, setSearch] = React.useState("");

  const toggleTheme = (): void => {
    const next = theme === "light" ? "dark" : "light";
    setTheme(next);
    if (typeof document !== "undefined") {
      document.documentElement.classList.toggle("dark", next === "dark");
    }
  };

  return (
    <header className="sticky top-0 z-20 flex h-16 items-center gap-4 border-b border-ink-100 glass px-6">
      {/* Breadcrumbs */}
      <nav aria-label="Fil d'Ariane" className="flex min-w-0 items-center gap-1.5">
        {breadcrumbs && breadcrumbs.length > 0 ? (
          breadcrumbs.map((c, i) => (
            <React.Fragment key={`${c.label}-${i}`}>
              {i > 0 && (
                <ChevronRight className="h-3.5 w-3.5 text-ink-300" aria-hidden />
              )}
              <span
                className={cn(
                  "text-sm tracking-tight",
                  i === breadcrumbs.length - 1
                    ? "font-medium text-ink-900"
                    : "text-ink-500",
                )}
              >
                {c.label}
              </span>
            </React.Fragment>
          ))
        ) : (
          <span className="text-sm text-ink-500">Maison</span>
        )}
      </nav>

      {/* Search */}
      <div className="ml-6 hidden flex-1 max-w-md md:block">
        <label className="relative block">
          <Search
            className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400"
            aria-hidden
          />
          <input
            type="search"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder={searchPlaceholder ?? "Rechercher une chambre, un client, une réservation…"}
            className="h-9 w-full rounded-md border border-ink-200 bg-canvas pl-9 pr-12 text-sm placeholder:text-ink-400 transition-all duration-200 focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20"
          />
          <kbd className="pointer-events-none absolute right-3 top-1/2 hidden -translate-y-1/2 rounded border border-ink-200 bg-canvas-subtle px-1.5 py-0.5 text-[10px] font-mono text-ink-500 sm:inline-block">
            ⌘K
          </kbd>
        </label>
      </div>

      {beforeActions && <div className="ml-auto flex items-center gap-2">{beforeActions}</div>}

      <div className="ml-auto flex items-center gap-1">
        <IconButton label="Langue">
          <Globe className="h-4 w-4" />
          <span className="ml-1.5 text-xs font-medium uppercase tracking-wider">FR</span>
        </IconButton>
        <IconButton label="Notifications">
          <NotificationBell />
        </IconButton>
        <IconButton onClick={toggleTheme} label={theme === "light" ? "Mode sombre" : "Mode clair"}>
          {theme === "light" ? <Moon className="h-4 w-4" /> : <Sun className="h-4 w-4" />}
        </IconButton>
        {user && (
          <div className="ml-2 flex items-center gap-3 rounded-md px-3 py-1.5">
            <div className="hidden text-right sm:block">
              <p className="text-xs font-medium leading-tight text-ink-900">{user.name}</p>
              <p className="text-[10px] uppercase tracking-wider text-gold-700 leading-tight">
                {user.role ?? "Direction"}
              </p>
            </div>
            <div className="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-ink-700 to-ink-900 text-white text-xs font-medium ring-2 ring-canvas">
              {user.name
                .split(/[\s-]+/)
                .slice(0, 2)
                .map((p) => p[0]?.toUpperCase())
                .join("")}
            </div>
          </div>
        )}
      </div>
    </header>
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

/**
 * Sprint C1 + F4-T5 — M41 Notification bell.
 * Primary updates are driven by the `notification.new` Reverb event;
 * polling falls back to 30s (was 10s) for missed events.
 */
function NotificationBell() {
  const { session } = useSessionContext();
  const establishmentId = useEstablishmentStore((s) => s.activeEstablishmentId);
  const qc = useQueryClient();

  // F4-T5 — Reverb: invalidate unread-count on every notification event.
  useReverbChannel(
    establishmentId ? `private-establishment.${establishmentId}` : null,
    {
      "notification.new": () => {
        qc.invalidateQueries({ queryKey: queryKeys.notifications.unreadCount() });
      },
      "notification.read": () => {
        qc.invalidateQueries({ queryKey: queryKeys.notifications.unreadCount() });
      },
    },
  );

  const count = useQuery({
    enabled: !!session,
    refetchInterval: 30_000, // F4-T5 — fallback only
    queryKey: queryKeys.notifications.unreadCount(),
    queryFn: async (): Promise<number> => {
      if (!session) return 0;
      const client = createApiClient({ session });
      const res = await client.notifications.unreadCount();
      return res.data?.count ?? 0;
    },
  });
  const unread = count.data ?? 0;
  return (
    <a
      href="/notifications"
      aria-label="Notifications"
      title={`Notifications${unread > 0 ? ` (${unread} non lues)` : ""}`}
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
