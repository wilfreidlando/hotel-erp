"use client";

import * as React from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  LayoutDashboard,
  Building2,
  Hotel,
  CalendarCheck,
  BedDouble,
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
  PackageOpen,
  ShoppingCart,
  Truck,
  Wallet,
  ScrollText,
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
    ],
  },
  {
    label: "Hébergement",
    items: [
      { href: "/rooms", label: "Chambres", icon: BedDouble },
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
      { href: "/support", label: "Support Maison", icon: LifeBuoy },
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

export function Sidebar({ collapsed, onToggle, user, onSignOut }: SidebarProps) {
  const pathname = usePathname();

  return (
    <aside
      className={cn(
        "fixed inset-y-0 left-0 z-30 hidden flex-col border-r border-ink-100 bg-canvas md:flex",
        "transition-[width] duration-300 ease-elegant",
        collapsed ? "w-[68px]" : "w-64",
      )}
      aria-label="Navigation principale"
    >
      {/* Brand */}
      <div className="flex h-16 items-center border-b border-ink-100 px-5">
        <Link href="/dashboard" className="flex items-center gap-2.5 min-w-0">
          <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-ink-900 text-gold-500">
            <Hotel className="h-4 w-4" />
          </div>
          {!collapsed && (
            <div className="min-w-0">
              <p className="font-display text-base font-medium leading-tight tracking-tight text-ink-900">
                Maison
              </p>
              <p className="text-[10px] uppercase tracking-[0.2em] text-gold-700 leading-tight">
                Hospitality Suite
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
              <p className="px-5 pb-2 text-[10px] font-medium uppercase tracking-[0.2em] text-ink-400">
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
                        "group relative flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium tracking-tight transition-all duration-200",
                        active
                          ? "bg-ink-50 text-ink-900"
                          : "text-ink-500 hover:bg-canvas-subtle hover:text-ink-900",
                        collapsed && "justify-center px-2",
                      )}
                    >
                      <Icon
                        className={cn(
                          "h-[18px] w-[18px] shrink-0 transition-colors",
                          active ? "text-gold-600" : "text-ink-400 group-hover:text-ink-700",
                        )}
                      />
                      {!collapsed && <span className="truncate">{label}</span>}
                      {active && !collapsed && (
                        <span
                          aria-hidden
                          className="absolute right-3 h-1.5 w-1.5 rounded-full bg-gold-500"
                        />
                      )}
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
        <div className="mx-3 mb-3 rounded-lg border border-ink-100 bg-canvas-subtle/60 p-4">
          <div className="flex items-center gap-2">
            <Sparkles className="h-4 w-4 text-gold-600" />
            <p className="text-xs font-medium text-ink-900">Suite Premium</p>
          </div>
          <p className="mt-2 text-xs leading-relaxed text-ink-500">
            Débloquez les modules BI, distribution et facturation avancée.
          </p>
          <Link
            href="/subscription"
            className="mt-3 inline-flex items-center gap-1 text-xs font-medium text-gold-700 hover:text-gold-800"
          >
            Découvrir →
          </Link>
        </div>
      )}

      {/* Footer: user + collapse toggle */}
      <div className="border-t border-ink-100 p-3">
        {user && !collapsed && (
          <div className="mb-2 flex items-center gap-3 rounded-md px-2 py-2">
            <Avatar name={user.name} size="sm" />
            <div className="min-w-0 flex-1">
              <p className="truncate text-xs font-medium text-ink-900">{user.name}</p>
              <p className="truncate text-[10px] text-ink-500">{user.email}</p>
            </div>
            {onSignOut && (
              <button
                type="button"
                onClick={onSignOut}
                className="rounded-md p-1 text-ink-400 transition-colors hover:bg-ink-100 hover:text-ink-900"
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
          className="flex w-full items-center justify-center gap-2 rounded-md px-3 py-2 text-xs font-medium text-ink-500 transition-colors hover:bg-canvas-subtle hover:text-ink-900"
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
