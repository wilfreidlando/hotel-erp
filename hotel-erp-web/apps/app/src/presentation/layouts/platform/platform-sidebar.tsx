"use client";

import * as React from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  LayoutDashboard,
  Tags,
  Building2,
  Landmark,
  ClipboardCheck,
  Receipt,
  CreditCard,
  LifeBuoy,
  ShieldCheck,
  ChevronsLeft,
  ChevronsRight,
  ChevronDown,
  Sparkles,
  Activity,
  Globe,
  Users,
} from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { Avatar } from "@/presentation/primitives";
import { Sheet } from "@/presentation/primitives/sheet";
import { useSessionContext } from "@/application/session/session-provider";
import { hasPermission } from "@hotel-erp/auth";

interface NavItem {
  href: string;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  /** Optional badge — e.g. "Beta" or count. */
  badge?: string;
  /**
   * Permission `platform.*` requise pour voir l'item. `undefined` =
   * pas de garde côté route aujourd'hui (`require.permission` absent
   * sur ces endpoints — seul `platform.admin` s'applique) : gater le
   * menu sur une permission que le serveur ne vérifie pas donnerait
   * une fausse impression de sécurité, donc ces items restent visibles
   * à tout membre de l'équipe plateforme tant que le serveur n'est
   * pas lui-même durci route par route (dette M4-É11 restante, hors
   * de ce lot).
   */
  permission?: string;
}

interface NavSection {
  label: string;
  items: NavItem[];
}

function buildNavSections(pendingValidationCount: number): NavSection[] {
  return [
    {
      label: "Pilotage",
      items: [
        { href: "/platform/dashboard", label: "Vue d'ensemble", icon: LayoutDashboard },
      ],
    },
    {
      label: "Catalogue",
      items: [
        { href: "/platform/plans", label: "Plans d'abonnement", icon: Tags },
        { href: "/platform/groups", label: "Groupes hôteliers", icon: Landmark },
      ],
    },
    {
      label: "Clients",
      items: [
        { href: "/platform/tenants", label: "Établissements", icon: Building2 },
        {
          href: "/platform/establishments/pending-validation",
          label: "File de validation",
          icon: ClipboardCheck,
          badge: pendingValidationCount > 0 ? String(pendingValidationCount) : undefined,
        },
        { href: "/platform/all-subscriptions", label: "Souscriptions", icon: Receipt },
        { href: "/platform/billing", label: "Facturation SaaS", icon: CreditCard },
      ],
    },
    {
      label: "Support",
      items: [
        { href: "/platform/support", label: "Demandes de support", icon: LifeBuoy, permission: "platform.support.ticket.read" },
        { href: "/platform/team", label: "Équipe plateforme", icon: Users, permission: "platform.team.list" },
        { href: "/platform/roles", label: "Rôles & permissions", icon: ShieldCheck },
        { href: "/platform/audit-logs", label: "Journal d'audit", icon: Activity },
      ],
    },
  ];
}

function isSectionActive(section: NavSection, pathname: string): boolean {
  return section.items.some(
    (i) => pathname === i.href || pathname.startsWith(i.href + "/"),
  );
}

/**
 * Nav groupée en accordéon — même patron que `sidebar.tsx`
 * (établissement) : seule la section active est dépliée par défaut,
 * un clic sur l'en-tête replie/déplie. Partagé entre le rail desktop
 * et le tiroir mobile.
 */
function PlatformSidebarNav({
  sections,
  collapsed,
  pathname,
  onNavigate,
}: {
  sections: NavSection[];
  collapsed: boolean;
  pathname: string;
  onNavigate?: () => void;
}) {
  const [openSection, setOpenSection] = React.useState<string>(() => {
    const active = sections.find((s) => isSectionActive(s, pathname));
    return active?.label ?? sections[0]?.label ?? "";
  });

  return (
    <nav className="flex-1 overflow-y-auto py-4">
      {sections.map((section) => {
        const open = collapsed || openSection === section.label;
        return (
          <div key={section.label} className={cn("mb-2", collapsed && "mb-4")}>
            {!collapsed && (
              <button
                type="button"
                onClick={() => setOpenSection(open ? "" : section.label)}
                aria-expanded={open}
                className="flex w-full items-center justify-between gap-2 px-5 py-2 text-[10px] font-medium uppercase tracking-[0.2em] text-rail-ink-soft transition-colors hover:text-rail-ink"
              >
                <span>{section.label}</span>
                <ChevronDown
                  className={cn(
                    "h-3 w-3 shrink-0 transition-transform duration-200",
                    open && "rotate-180",
                  )}
                  aria-hidden
                />
              </button>
            )}
            {open && (
              <ul className="space-y-0.5 px-2.5 pb-2">
                {section.items.map(({ href, label, icon: Icon, badge }) => {
                  const active = pathname === href || pathname.startsWith(href + "/");
                  return (
                    <li key={href}>
                      <Link
                        href={href}
                        title={collapsed ? label : undefined}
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
                            <span className="truncate flex-1">{label}</span>
                            {badge && (
                              <span className="rounded-full bg-gold-100 px-1.5 py-0.5 text-[9px] font-medium uppercase tracking-wider text-gold-800">
                                {badge}
                              </span>
                            )}
                            {active && (
                              <span
                                aria-hidden
                                className="absolute right-2 top-1/2 h-1.5 w-1.5 -translate-y-1/2 rounded-full bg-gold-500"
                              />
                            )}
                          </>
                        )}
                      </Link>
                    </li>
                  );
                })}
              </ul>
            )}
          </div>
        );
      })}
    </nav>
  );
}

function PlatformSidebarBrand({ collapsed }: { collapsed: boolean }) {
  return (
    <div className="flex h-16 items-center border-b border-rail-line px-5">
      <Link href="/platform/dashboard" className="flex items-center gap-2.5 min-w-0">
        <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-gold-gradient text-onGold">
          <Sparkles className="h-4 w-4" />
        </div>
        {!collapsed && (
          <div className="min-w-0">
            <p className="font-display text-base font-medium leading-tight tracking-tight text-rail-ink">MYHOTEL237</p>
            <p className="text-[10px] uppercase tracking-[0.25em] text-rail-gold">Console plateforme</p>
          </div>
        )}
      </Link>
    </div>
  );
}

function PlatformSidebarUserFooter({
  user,
  collapsed,
  onSignOut,
}: {
  user?: { name: string; email: string } | null;
  collapsed: boolean;
  onSignOut?: () => void;
}) {
  if (!user || collapsed) return null;
  return (
    <div className="mb-2 flex items-center gap-3 rounded-md px-2 py-2">
      <Avatar name={user.name} size="sm" />
      <div className="min-w-0 flex-1">
        <p className="truncate text-xs font-medium text-rail-ink">{user.name}</p>
        <div className="flex items-center gap-1">
          <Globe className="h-3 w-3 text-gold-600" />
          <p className="truncate text-[10px] text-rail-ink-soft">{user.email}</p>
        </div>
      </div>
      {onSignOut && (
        <button
          type="button"
          onClick={onSignOut}
          className="rounded-md p-1 text-rail-ink-soft hover:bg-white/[0.06] hover:text-rail-ink"
          aria-label="Se déconnecter"
          title="Se déconnecter"
        >
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <polyline points="16 17 21 12 16 7" />
            <line x1="21" y1="12" x2="9" y2="12" />
          </svg>
        </button>
      )}
    </div>
  );
}

export interface PlatformSidebarProps {
  collapsed: boolean;
  onToggle: () => void;
  user?: { name: string; email: string } | null;
  onSignOut?: () => void;
  /** SA-É2 (SA-10) — nombre d'établissements en attente de validation. */
  pendingValidationCount?: number;
  /** Tiroir mobile (< 768px) — la sidebar fixe reste masquée sous ce
   *  seuil ; ce tiroir la remplace. */
  mobileOpen?: boolean;
  onCloseMobile?: () => void;
}

export function PlatformSidebar({
  collapsed,
  onToggle,
  user,
  onSignOut,
  pendingValidationCount = 0,
  mobileOpen,
  onCloseMobile,
}: PlatformSidebarProps) {
  const pathname = usePathname();
  const { session } = useSessionContext();
  const sections = buildNavSections(pendingValidationCount).map((section) => ({
    ...section,
    items: section.items.filter((i) => i.permission === undefined || hasPermission(session, i.permission)),
  }));

  return (
    <>
      <aside
        className={cn(
          "fixed inset-y-0 left-0 z-30 hidden flex-col bg-rail md:flex",
          "transition-[width] duration-300 ease-elegant",
          collapsed ? "w-[68px]" : "w-64",
        )}
        aria-label="Navigation plateforme"
      >
        <PlatformSidebarBrand collapsed={collapsed} />
        <PlatformSidebarNav sections={sections} collapsed={collapsed} pathname={pathname} />
        <div className="border-t border-rail-line p-3">
          <PlatformSidebarUserFooter user={user} collapsed={collapsed} onSignOut={onSignOut} />
          <button
            type="button"
            onClick={onToggle}
            className="flex w-full items-center justify-center gap-2 rounded-md px-3 py-2 text-xs font-medium text-rail-ink-soft hover:bg-white/[0.04] hover:text-rail-ink"
          >
            {collapsed ? <ChevronsRight className="h-4 w-4" /> : (
              <>
                <ChevronsLeft className="h-4 w-4" />
                <span>Réduire</span>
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
          <PlatformSidebarBrand collapsed={false} />
          <PlatformSidebarNav sections={sections} collapsed={false} pathname={pathname} onNavigate={onCloseMobile} />
          <div className="border-t border-rail-line p-3">
            <PlatformSidebarUserFooter user={user} collapsed={false} onSignOut={onSignOut} />
          </div>
        </div>
      </Sheet>
    </>
  );
}
