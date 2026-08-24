"use client";

import * as React from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  LayoutDashboard,
  Building2,
  Tags,
  CreditCard,
  Users,
  UserCog,
  ShieldCheck,
  Bell,
  ChevronsLeft,
  ChevronsRight,
  Building,
} from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { Avatar } from "@/presentation/primitives";
import { Sheet } from "@/presentation/primitives/sheet";
import { useT } from "@/i18n/i18n";
import { useSessionContext } from "@/application/session/session-provider";
import { hasPermission } from "@hotel-erp/auth";

interface NavItem {
  href: string;
  /** i18n key under `group.nav.*`. */
  labelKey: string;
  icon: React.ComponentType<{ className?: string }>;
  /**
   * Whether this item should currently be rendered.
   *
   * Reste `false` pour un écran dont la route n'existe pas encore
   * côté app — aucun lien mort dans le DOM (cf. règle interfaces :
   * « pas de lien qui ne mène nulle part »).
   */
  enabled: boolean;
  /**
   * Permission `group.*` requise pour voir l'item. `undefined` = pas
   * de permission dédiée (écran commun à tous les rôles groupe, ex.
   * notifications) — toujours visible.
   *
   * GR-É14 (fermé) : `session.permissions` résout désormais réellement
   * le périmètre GROUP (`GET /auth/me`, vérifié en HTTP réel — un
   * `group_admin` reçoit 33 permissions `group.*`). Ce tableau
   * consulte maintenant `useHasPermission` au lieu d'un `enabled`
   * statique identique pour les cinq rôles groupe.
   */
  permission?: string;
}

const NAV_ITEMS: NavItem[] = [
  { href: "/group/dashboard", labelKey: "group.nav.dashboard", icon: LayoutDashboard, enabled: true, permission: "group.dashboard.view" },
  // Vague A.2 — 9 août 2026 : 4 écrans livrés (établissements,
  // marques, souscription, membres). L'écran « Journal d'audit »
  // reste différé tant que la route `/group/audit-logs` n'existe
  // pas côté backend (cf. audit C-2 du 9 août 2026).
  { href: "/group/establishments", labelKey: "group.nav.establishments", icon: Building2, enabled: true, permission: "group.establishment.list" },
  // GR-4bis (21 août 2026) — désignation et révocation du directeur
  // d'établissement, seul acte de configuration que le groupe exerce
  // sur un établissement (I-GR4 : jamais sa configuration métier).
  { href: "/group/directors", labelKey: "group.nav.directors", icon: UserCog, enabled: true, permission: "group.establishment.designate_director" },
  { href: "/group/brands", labelKey: "group.nav.brands", icon: Tags, enabled: true, permission: "group.brand.read" },
  { href: "/group/subscription", labelKey: "group.nav.subscription", icon: CreditCard, enabled: true, permission: "group.subscription.read" },
  { href: "/group/members", labelKey: "group.nav.members", icon: Users, enabled: true, permission: "group.member.list" },
  // GR-É14 (audit du 20 août 2026, corrigé le 21) : ces deux écrans
  // existaient déjà côté route mais n'étaient reliés depuis aucune
  // navigation — `/group/roles` était un lien mort, `/group/notifications`
  // n'était atteignable que par la cloche du bandeau.
  { href: "/group/roles", labelKey: "group.nav.roles", icon: ShieldCheck, enabled: true, permission: "group.role.read" },
  // Pas de permission `group.notification.*` dans le catalogue —
  // écran commun, non gaté.
  { href: "/group/notifications", labelKey: "group.nav.notifications", icon: Bell, enabled: true },
];

export interface GroupSidebarProps {
  collapsed: boolean;
  onToggle: () => void;
  user?: { name: string; email: string } | null;
  onSignOut?: () => void;
  /** Tiroir mobile (< 768px) — la sidebar fixe reste masquée sous ce
   *  seuil ; ce tiroir la remplace. */
  mobileOpen?: boolean;
  onCloseMobile?: () => void;
}

function GroupSidebarNav({
  visibleItems,
  collapsed,
  pathname,
  onNavigate,
}: {
  visibleItems: NavItem[];
  collapsed: boolean;
  pathname: string;
  onNavigate?: () => void;
}) {
  const t = useT();
  return (
    <nav className="flex-1 overflow-y-auto py-4">
      <ul className="space-y-0.5 px-2.5">
        {visibleItems.map(({ href, labelKey, icon: Icon }) => {
          const active = pathname === href || pathname.startsWith(href + "/");
          return (
            <li key={href}>
              <Link
                href={href}
                title={collapsed ? t(labelKey) : undefined}
                onClick={onNavigate}
                className={cn(
                  "group relative flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium tracking-tight transition-colors",
                  active
                    ? "bg-rail-active text-rail-ink"
                    : "text-rail-ink-soft hover:bg-white/[0.04] hover:text-rail-ink",
                  collapsed && "justify-center px-2",
                )}
              >
                <Icon
                  className={cn(
                    "h-[18px] w-[18px] shrink-0 transition-colors",
                    active ? "text-rail-gold" : "text-rail-ink-soft group-hover:text-rail-ink",
                  )}
                />
                {!collapsed && (
                  <>
                    <span className="truncate flex-1">{t(labelKey)}</span>
                    {active && (
                      <span
                        aria-hidden
                        className="absolute right-2 top-1/2 h-1.5 w-1.5 -translate-y-1/2 rounded-full bg-rail-gold"
                      />
                    )}
                  </>
                )}
              </Link>
            </li>
          );
        })}
      </ul>
    </nav>
  );
}

function GroupSidebarBrand({ collapsed }: { collapsed: boolean }) {
  const t = useT();
  return (
    <div className="flex h-16 items-center border-b border-rail-line px-5">
      <Link href="/group/dashboard" className="flex items-center gap-2.5 min-w-0">
        <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-gold-gradient text-onGold">
          <Building className="h-4 w-4" />
        </div>
        {!collapsed && (
          <div className="min-w-0">
            <p className="font-display text-base font-medium leading-tight tracking-tight text-rail-ink">
              {t("group.shell.brandTitle")}
            </p>
            <p className="text-[10px] uppercase tracking-[0.25em] text-rail-gold">
              {t("group.shell.brandSubtitle")}
            </p>
          </div>
        )}
      </Link>
    </div>
  );
}

function GroupSidebarUserFooter({
  user,
  collapsed,
  onSignOut,
}: {
  user?: { name: string; email: string } | null;
  collapsed: boolean;
  onSignOut?: () => void;
}) {
  const t = useT();
  if (!user || collapsed) return null;
  return (
    <div className="mb-2 flex items-center gap-3 rounded-md px-2 py-2">
      <Avatar name={user.name} size="sm" />
      <div className="min-w-0 flex-1">
        <p className="truncate text-xs font-medium text-rail-ink">{user.name}</p>
        <p className="truncate text-[10px] text-rail-ink-soft">{user.email}</p>
      </div>
      {onSignOut && (
        <button
          type="button"
          onClick={onSignOut}
          className="rounded-md p-1 text-rail-ink-soft hover:bg-white/[0.06] hover:text-rail-ink"
          aria-label={t("auth.signOut")}
          title={t("auth.signOut")}
        >
          <svg
            width="14"
            height="14"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden
          >
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <polyline points="16 17 21 12 16 7" />
            <line x1="21" y1="12" x2="9" y2="12" />
          </svg>
        </button>
      )}
    </div>
  );
}

/**
 * Group portal sidebar — neutral palette, sans accent saturé.
 *
 * Différences avec `platform-sidebar` :
 *   - rail espresso constant (D-043 décision 2), comme les deux autres
 *     portails — l'ancienne restriction « pas de teinte or » (D-041 §3,
 *     supersédée) ne s'applique plus ;
 *   - un écran non livré reste masqué plutôt qu'affiché désactivé —
 *     aucun lien mort dans l'interface ;
 *   - marqueur `Building` (siège) plutôt que `Sparkles` ;
 *   - liste plate, pas de sections : pas d'accordéon ici (rien à
 *     regrouper), contrairement aux sidebars établissement/plateforme.
 */
export function GroupSidebar({ collapsed, onToggle, user, onSignOut, mobileOpen, onCloseMobile }: GroupSidebarProps) {
  const pathname = usePathname();
  const t = useT();
  const { session } = useSessionContext();
  const visibleItems = NAV_ITEMS.filter(
    (i) => i.enabled && (i.permission === undefined || hasPermission(session, i.permission)),
  );

  return (
    <>
      <aside
        className={cn(
          "fixed inset-y-0 left-0 z-30 hidden flex-col bg-rail md:flex",
          "transition-[width] duration-300 ease-elegant",
          collapsed ? "w-[68px]" : "w-64",
        )}
        aria-label={t("group.shell.ariaNav")}
      >
        <GroupSidebarBrand collapsed={collapsed} />
        <GroupSidebarNav visibleItems={visibleItems} collapsed={collapsed} pathname={pathname} />
        <div className="border-t border-rail-line p-3">
          <GroupSidebarUserFooter user={user} collapsed={collapsed} onSignOut={onSignOut} />
          <button
            type="button"
            onClick={onToggle}
            className="flex w-full items-center justify-center gap-2 rounded-md px-3 py-2 text-xs font-medium text-rail-ink-soft hover:bg-white/[0.04] hover:text-rail-ink"
          >
            {collapsed ? (
              <ChevronsRight className="h-4 w-4" />
            ) : (
              <>
                <ChevronsLeft className="h-4 w-4" />
                <span>{t("group.shell.collapse")}</span>
              </>
            )}
          </button>
        </div>
      </aside>

      <Sheet
        open={!!mobileOpen}
        onClose={() => onCloseMobile?.()}
        side="left"
        className="max-w-[280px] bg-rail p-0 md:hidden"
      >
        <div className="flex h-full flex-col">
          <GroupSidebarBrand collapsed={false} />
          <GroupSidebarNav visibleItems={visibleItems} collapsed={false} pathname={pathname} onNavigate={onCloseMobile} />
          <div className="border-t border-rail-line p-3">
            <GroupSidebarUserFooter user={user} collapsed={false} onSignOut={onSignOut} />
          </div>
        </div>
      </Sheet>
    </>
  );
}
