"use client";

import * as React from "react";
import Link from "next/link";
import { Bell, Search, ChevronRight, Sun, Moon, Laptop, Sparkles, LogOut, UserCircle, Check, Menu } from "lucide-react";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { cn } from "@hotel-erp/utils";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import { useEstablishmentId } from "@hotel-erp/state";
import { useReverbChannel } from "@/application/realtime/reverb-provider";
import { queryKeys } from "@hotel-erp/query";
import { useTheme, type ThemeChoice } from "@/application/theme/use-theme";
import { LanguageSwitcher } from "@/i18n/language-switcher";
import { useT } from "@/i18n/i18n";
import { AssistantDrawer } from "./assistant-drawer";

export interface TopbarProps {
  breadcrumbs?: { label: string; href?: string }[];
  user?: { name: string; email: string; role?: string } | null;
  onSignOut?: () => void;
  /** Optional override for the search placeholder. */
  searchPlaceholder?: string;
  /** Optional content to render between the breadcrumbs/search and the
   *  right-aligned actions (e.g. an EstablishmentSwitcher). */
  beforeActions?: React.ReactNode;
  /** Ouvre le tiroir de navigation mobile — bouton visible uniquement
   *  sous le seuil `md` (768px), là où la sidebar fixe est masquée. */
  onOpenMobileNav?: () => void;
}

/**
 * Topbar — recherche, assistant, notifications, profil.
 *
 * Le profil est un cercle avatar : cliquer ouvre un menu (thème,
 * mon compte, déconnexion) plutôt que d'exposer un bouton de bascule
 * de thème séparé — un seul point d'entrée pour les réglages de
 * session. Voir D-043 (Direction visuelle « Maison »).
 */
export function Topbar({ breadcrumbs, user, onSignOut, searchPlaceholder, beforeActions, onOpenMobileNav }: TopbarProps) {
  const [search, setSearch] = React.useState("");
  const [assistantOpen, setAssistantOpen] = React.useState(false);
  const t = useT();

  return (
    // Fragment, pas juste <header> : `AssistantDrawer` doit être un
    // frère du header, jamais son enfant. `backdrop-blur-md` sur le
    // header pose un `backdrop-filter`, qui crée un nouveau bloc de
    // confinement CSS pour tout descendant en `position: fixed` — le
    // panneau se retrouvait coincé à la hauteur du header (~64px)
    // au lieu de couvrir l'écran. Trouvé en vérifiant le rendu réel.
    <>
    <header className="sticky top-0 z-20 flex h-16 items-center gap-4 border-b border-line bg-paper-raised/90 px-6 backdrop-blur-md">
      {/* Le fil d'Ariane vit dans PageHeader, au niveau du contenu de
          page (comme le gabarit de référence) — pas dans la barre
          d'en-tête globale, qui reste réservée à la recherche et aux
          actions de session. */}
      {onOpenMobileNav && (
        <button
          type="button"
          onClick={onOpenMobileNav}
          aria-label="Ouvrir le menu de navigation"
          title="Menu"
          className="-ml-2 inline-flex h-9 w-9 items-center justify-center rounded-md text-ink-500 transition-colors hover:bg-canvas-subtle hover:text-ink-900 md:hidden"
        >
          <Menu className="h-5 w-5" />
        </button>
      )}
      {/* Search */}
      <div className="hidden flex-1 max-w-md md:block">
        <label className="relative block">
          <Search
            className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400"
            aria-hidden
          />
          <input
            type="search"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder={searchPlaceholder ?? t("nav.search")}
            className="h-9 w-full rounded-md border border-ink-200 bg-canvas pl-9 pr-12 text-sm placeholder:text-ink-400 transition-all duration-200 focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20"
          />
          <kbd className="pointer-events-none absolute right-3 top-1/2 hidden -translate-y-1/2 rounded border border-ink-200 bg-canvas-subtle px-1.5 py-0.5 text-[10px] font-mono text-ink-500 sm:inline-block">
            ⌘K
          </kbd>
        </label>
      </div>

      {beforeActions && <div className="ml-auto flex items-center gap-2">{beforeActions}</div>}

      <div className="ml-auto flex items-center gap-1">
        <LanguageSwitcher />
        <IconButton label="Assistant" onClick={() => setAssistantOpen(true)}>
          <Sparkles className="h-4 w-4" />
        </IconButton>
        <IconButton label="Notifications" asChild>
          <NotificationBell />
        </IconButton>
        {user && <ProfileMenu user={user} onSignOut={onSignOut} />}
      </div>
    </header>

    <AssistantDrawer open={assistantOpen} onClose={() => setAssistantOpen(false)} />
    </>
  );
}

function IconButton({
  children,
  label,
  onClick,
  asChild,
}: {
  children: React.ReactNode;
  label: string;
  onClick?: () => void;
  asChild?: boolean;
}) {
  if (asChild) return <>{children}</>;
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
  const establishmentId = useEstablishmentId();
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

const THEME_OPTIONS: { value: ThemeChoice; label: string; icon: React.ComponentType<{ className?: string }> }[] = [
  { value: "light", label: "Clair", icon: Sun },
  { value: "dark", label: "Sombre", icon: Moon },
  { value: "system", label: "Système", icon: Laptop },
];

/**
 * Profil — cercle avatar, ouvre un menu au clic : thème, mon compte,
 * déconnexion. Remplace l'ancien bouton de bascule de thème isolé
 * (cassé — voir `use-theme.ts`) par un point d'entrée unique.
 * Exporté : réutilisé par `PlatformShell` et `GroupShell` (même
 * source de vérité pour le thème, plutôt qu'un état local par shell).
 */
export function ProfileMenu({
  user,
  onSignOut,
}: {
  user: { name: string; email: string; role?: string };
  onSignOut?: () => void;
}) {
  const [open, setOpen] = React.useState(false);
  const ref = React.useRef<HTMLDivElement>(null);
  const { choice, setChoice } = useTheme();

  React.useEffect(() => {
    function onClickOutside(e: MouseEvent): void {
      if (ref.current && !ref.current.contains(e.target as Node)) setOpen(false);
    }
    function onKey(e: KeyboardEvent): void {
      if (e.key === "Escape") setOpen(false);
    }
    if (open) {
      document.addEventListener("mousedown", onClickOutside);
      document.addEventListener("keydown", onKey);
      return () => {
        document.removeEventListener("mousedown", onClickOutside);
        document.removeEventListener("keydown", onKey);
      };
    }
    return undefined;
  }, [open]);

  const initials = user.name
    .split(/[\s-]+/)
    .slice(0, 2)
    .map((p) => p[0]?.toUpperCase())
    .join("");

  return (
    <div ref={ref} className="relative ml-1">
      <button
        type="button"
        onClick={() => setOpen((v) => !v)}
        aria-haspopup="menu"
        aria-expanded={open}
        aria-label={`Menu du profil — ${user.name}`}
        className="flex h-9 w-9 items-center justify-center rounded-full bg-gold-gradient text-onGold text-xs font-semibold ring-2 ring-canvas transition-shadow hover:shadow-gold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-500"
      >
        {initials}
      </button>

      {open && (
        <div
          role="menu"
          aria-label="Menu du profil"
          className="absolute right-0 top-full z-30 mt-2 w-64 overflow-hidden rounded-lg border border-line bg-paper-raised shadow-overlay animate-fade-in"
        >
          <div className="border-b border-line px-4 py-3">
            <p className="truncate text-sm font-medium text-ink-900">{user.name}</p>
            <p className="truncate text-xs text-ink-500">{user.email}</p>
          </div>

          <div className="border-b border-line px-2 py-2">
            <p className="px-2 py-1 text-[10px] font-medium uppercase tracking-[0.14em] text-ink-faint">
              Apparence
            </p>
            <div className="flex gap-1 px-1 pb-1">
              {THEME_OPTIONS.map((opt) => {
                const Icon = opt.icon;
                const active = choice === opt.value;
                return (
                  <button
                    key={opt.value}
                    type="button"
                    role="menuitemradio"
                    aria-checked={active}
                    onClick={() => setChoice(opt.value)}
                    className={cn(
                      "flex flex-1 flex-col items-center gap-1 rounded-md py-2 text-[11px] font-medium transition-colors",
                      active
                        ? "bg-gold-100 text-gold-700"
                        : "text-ink-500 hover:bg-canvas-subtle hover:text-ink-900",
                    )}
                  >
                    <Icon className="h-4 w-4" />
                    {opt.label}
                    {active && <Check className="h-3 w-3" aria-hidden />}
                  </button>
                );
              })}
            </div>
          </div>

          <div className="py-1.5">
            <Link
              href="/account"
              role="menuitem"
              onClick={() => setOpen(false)}
              className="flex items-center gap-2.5 px-4 py-2 text-sm text-ink-700 transition-colors hover:bg-canvas-subtle hover:text-ink-900"
            >
              <UserCircle className="h-4 w-4 text-ink-400" />
              Mon compte
            </Link>
            {onSignOut && (
              <button
                type="button"
                role="menuitem"
                onClick={() => {
                  setOpen(false);
                  onSignOut();
                }}
                className="flex w-full items-center gap-2.5 px-4 py-2 text-left text-sm text-ruby-600 transition-colors hover:bg-ruby-50"
              >
                <LogOut className="h-4 w-4" />
                Se déconnecter
              </button>
            )}
          </div>
        </div>
      )}
    </div>
  );
}
