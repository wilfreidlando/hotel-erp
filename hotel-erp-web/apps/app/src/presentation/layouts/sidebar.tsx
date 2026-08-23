"use client";

import * as React from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  LayoutDashboard,
  LayoutGrid,
  Building2,
  Hotel,
  CalendarCheck,
  BedDouble,
  Map as MapIcon,
  Settings,
  MonitorSmartphone,
  CreditCard,
  Coffee,
  Receipt,
  Banknote,
  Utensils,
  Wrench,
  Plug,
  LifeBuoy,
  UserCog,
  Users,
  ChevronsLeft,
  ChevronsRight,
  Sparkles,
  Brush,
  Package,
  Truck,
  Handshake,
} from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { Avatar } from "@/presentation/primitives";

interface NavItem {
  href: string;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
}

interface NavSection {
  label: string;
  items: NavItem[];
}

const NAV_SECTIONS: NavSection[] = [
  {
    label: "Pilotage",
    items: [
      { href: "/dashboard", label: "Tableau de bord", icon: LayoutDashboard },
      { href: "/reservations", label: "Réservations", icon: CalendarCheck },
      { href: "/partners", label: "Partenaires", icon: Handshake },
    ],
  },
  {
    label: "Hébergement",
    items: [
      { href: "/rooms", label: "Chambres", icon: BedDouble },
      { href: "/rooms/rack", label: "Plan des chambres", icon: LayoutGrid },
      { href: "/rooms/cleaning", label: "Tableau de ménage", icon: Brush },
      { href: "/rooms/cartography", label: "Cartographie", icon: MapIcon },
      { href: "/categories", label: "Catégories", icon: Hotel },
      { href: "/housekeeping", label: "Housekeeping", icon: Brush },
      { href: "/maintenance", label: "Maintenance", icon: Wrench },
    ],
  },
  {
    label: "Restauration",
    items: [
      { href: "/pos", label: "Restaurant / Bar", icon: Coffee },
      { href: "/services", label: "Room service & Spa", icon: Utensils },
    ],
  },
  {
    label: "Stocks & Achats",
    items: [
      { href: "/inventory", label: "Stocks", icon: Package },
      { href: "/purchasing", label: "Approvisionnements", icon: Truck },
    ],
  },
  {
    label: "Caisse",
    items: [
      { href: "/billing", label: "Facturation", icon: Receipt },
      { href: "/departments", label: "Départements", icon: Building2 },
    ],
  },
  {
    label: "Établissement",
    items: [
      { href: "/pricing", label: "Plans & saisons", icon: Banknote },
      { href: "/establishments", label: "Établissements", icon: Building2 },
      { href: "/terminals", label: "Terminaux", icon: MonitorSmartphone },
    ],
  },
  {
    label: "Configuration",
    items: [
      { href: "/configuration", label: "Paramètres", icon: Settings },
      { href: "/integrations", label: "Intégrations", icon: Plug },
      { href: "/subscription", label: "Abonnement", icon: CreditCard },
    ],
  },
  {
    label: "Personnel",
    items: [
      { href: "/identity", label: "Utilisateurs", icon: Users },
    ],
  },
  {
    label: "Aide",
    items: [
      { href: "/support", label: "Support MYHOTEL237", icon: LifeBuoy },
    ],
  },
  {
    label: "Compte",
    items: [
      { href: "/account", label: "Mon compte", icon: UserCog },
    ],
  },
];

export interface SidebarProps {
  collapsed: boolean;
  onToggle: () => void;
  user?: { name: string; email: string } | null;
  onSignOut?: () => void;
}

/**
 * Rail de navigation — suit le thème (D-044, annule le rail constant
 * de D-043 décision 2) : quasi blanc en clair, quasi noir en sombre,
 * comme le gabarit de référence.
 */
export function Sidebar({ collapsed, onToggle, user, onSignOut }: SidebarProps) {
  const pathname = usePathname();

  return (
    <aside
      className={cn(
        "fixed inset-y-0 left-0 z-30 hidden flex-col bg-rail md:flex",
        "transition-[width] duration-300 ease-elegant",
        collapsed ? "w-[68px]" : "w-64",
      )}
      aria-label="Navigation principale"
    >
      {/* Brand */}
      <div className="flex h-16 items-center border-b border-rail-line px-5">
        <Link href="/dashboard" className="flex items-center gap-2.5 min-w-0">
          <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-gold-gradient text-onGold">
            <Hotel className="h-4 w-4" />
          </div>
          {!collapsed && (
            <div className="min-w-0">
              <p className="font-display text-base font-medium leading-tight tracking-tight text-rail-ink">
                MYHOTEL237
              </p>
              <p className="text-[10px] uppercase tracking-[0.2em] text-rail-gold leading-tight">
                Gestion hôtelière
              </p>
            </div>
          )}
        </Link>
      </div>

      {/* Navigation */}
      <nav className="flex-1 overflow-y-auto py-4">
        {NAV_SECTIONS.map((section) => (
          <div key={section.label} className={cn("mb-6", collapsed && "mb-4")}>
            {!collapsed && (
              <p className="px-5 pb-2 text-[10px] font-medium uppercase tracking-[0.2em] text-rail-ink-soft">
                {section.label}
              </p>
            )}
            <ul className="space-y-0.5 px-2.5">
              {section.items.map(({ href, label, icon: Icon }) => {
                const active =
                  pathname === href || pathname.startsWith(href + "/");
                return (
                  <li key={href}>
                    <Link
                      href={href}
                      title={collapsed ? label : undefined}
                      className={cn(
                        "group relative flex items-center gap-3 rounded-control px-3 py-2 text-sm font-medium tracking-tight transition-all duration-200",
                        active
                          ? "bg-rail-active text-rail-ink"
                          : "text-rail-ink-soft hover:bg-white/[0.04] hover:text-rail-ink",
                        collapsed && "justify-center px-2",
                      )}
                    >
                      {active && (
                        <span
                          aria-hidden
                          className="absolute -left-2.5 top-1.5 bottom-1.5 w-[2px] rounded-full bg-gradient-to-b from-transparent via-rail-gold to-transparent"
                        />
                      )}
                      <Icon
                        className={cn(
                          "h-[18px] w-[18px] shrink-0 transition-colors",
                          active ? "text-rail-gold" : "text-rail-ink-soft group-hover:text-rail-ink",
                        )}
                      />
                      {!collapsed && <span className="truncate">{label}</span>}
                    </Link>
                  </li>
                );
              })}
            </ul>
          </div>
        ))}
      </nav>

      {/* Upgrade card (only when expanded) */}
      {!collapsed && (
        <div className="mx-3 mb-3 rounded-card border border-rail-line bg-rail-raised p-4">
          <div className="flex items-center gap-2">
            <Sparkles className="h-4 w-4 text-rail-gold" />
            <p className="text-xs font-medium text-rail-ink">Suite Premium</p>
          </div>
          <p className="mt-2 text-xs leading-relaxed text-rail-ink-soft">
            Débloquez les modules BI, distribution et facturation avancée.
          </p>
          <Link
            href="/subscription"
            className="mt-3 inline-flex items-center gap-1 text-xs font-medium text-rail-gold hover:text-gold-300"
          >
            Découvrir →
          </Link>
        </div>
      )}

      {/* Footer: user + collapse toggle */}
      <div className="border-t border-rail-line p-3">
        {user && !collapsed && (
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
                className="rounded-md p-1 text-rail-ink-soft transition-colors hover:bg-white/[0.06] hover:text-rail-ink"
                aria-label="Se déconnecter"
                title="Se déconnecter"
              >
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                  <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                  <polyline points="16 17 21 12 16 7" />
                  <line x1="21" y1="12" x2="9" y2="12" />
                </svg>
              </button>
            )}
          </div>
        )}
        <button
          type="button"
          onClick={onToggle}
          className="flex w-full items-center justify-center gap-2 rounded-md px-3 py-2 text-xs font-medium text-rail-ink-soft transition-colors hover:bg-white/[0.04] hover:text-rail-ink"
        >
          {collapsed ? (
            <ChevronsRight className="h-4 w-4" />
          ) : (
            <>
              <ChevronsLeft className="h-4 w-4" />
              <span>Réduire</span>
            </>
          )}
        </button>
      </div>
    </aside>
  );
}
