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
  ChevronDown,
  Brush,
  Package,
  Truck,
  Handshake,
  Calculator,
  Star,
  MessageSquareWarning,
  BarChart3,
  Contact,
  Activity,
  FileStack,
} from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { Avatar } from "@/presentation/primitives";
import { Sheet } from "@/presentation/primitives/sheet";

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
      { href: "/bi", label: "Indicateurs (BI)", icon: BarChart3 },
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
    label: "Relation client",
    items: [
      { href: "/guests", label: "Clients", icon: Contact },
      { href: "/reputation", label: "Réputation & avis", icon: Star },
      { href: "/complaints", label: "Réclamations", icon: MessageSquareWarning },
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
      { href: "/accounting", label: "Comptabilité", icon: Calculator },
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
      { href: "/audit-logs", label: "Journal d'audit", icon: Activity },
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

function isSectionActive(section: NavSection, pathname: string): boolean {
  return section.items.some(
    (i) => pathname === i.href || pathname.startsWith(i.href + "/"),
  );
}

/**
 * Nav groupée en accordéon : par défaut, seule la section qui contient
 * la route active est dépliée — les autres restent repliées pour que
 * le menu tienne dans la hauteur d'écran malgré le nombre croissant
 * de modules. Un clic sur l'en-tête de section replie/déplie.
 *
 * Composant partagé entre le rail desktop et le tiroir mobile (même
 * état, même comportement des deux côtés).
 */
function SidebarNav({
  collapsed,
  pathname,
  onNavigate,
}: {
  collapsed: boolean;
  pathname: string;
  onNavigate?: () => void;
}) {
  const [openSection, setOpenSection] = React.useState<string>(() => {
    const active = NAV_SECTIONS.find((s) => isSectionActive(s, pathname));
    return active?.label ?? NAV_SECTIONS[0]?.label ?? "";
  });

  return (
    <nav className="flex-1 overflow-y-auto py-4">
      {NAV_SECTIONS.map((section) => {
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
                {section.items.map(({ href, label, icon: Icon }) => {
                  const active =
                    pathname === href || pathname.startsWith(href + "/");
                  return (
                    <li key={href}>
                      <Link
                        href={href}
                        title={collapsed ? label : undefined}
                        onClick={onNavigate}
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
            )}
          </div>
        );
      })}
    </nav>
  );
}

function SidebarBrand({ collapsed }: { collapsed: boolean }) {
  return (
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
  );
}

function SidebarUserFooter({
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
  );
}

export interface SidebarProps {
  collapsed: boolean;
  onToggle: () => void;
  user?: { name: string; email: string } | null;
  onSignOut?: () => void;
  /** Tiroir mobile (< 768px) — la sidebar fixe reste masquée sous ce
   *  seuil (cf. `hidden md:flex` ci-dessous) ; ce tiroir la remplace. */
  mobileOpen?: boolean;
  onCloseMobile?: () => void;
}

/**
 * Rail de navigation — suit le thème (D-044, annule le rail constant
 * de D-043 décision 2) : quasi blanc en clair, quasi noir en sombre,
 * comme le gabarit de référence.
 */
export function Sidebar({ collapsed, onToggle, user, onSignOut, mobileOpen, onCloseMobile }: SidebarProps) {
  const pathname = usePathname();

  return (
    <>
      <aside
        className={cn(
          "fixed inset-y-0 left-0 z-30 hidden flex-col bg-rail md:flex",
          "transition-[width] duration-300 ease-elegant",
          collapsed ? "w-[68px]" : "w-64",
        )}
        aria-label="Navigation principale"
      >
        <SidebarBrand collapsed={collapsed} />
        <SidebarNav collapsed={collapsed} pathname={pathname} />
        <div className="border-t border-rail-line p-3">
          <SidebarUserFooter user={user} collapsed={collapsed} onSignOut={onSignOut} />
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

      {/* Tiroir mobile — même contenu, toujours déplié (labels visibles),
          fermeture au clic sur un lien ou sur le fond assombri. */}
      <Sheet
        open={!!mobileOpen}
        onClose={() => onCloseMobile?.()}
        side="left"
        className="max-w-[280px] bg-rail p-0 md:hidden"
      >
        <div className="flex h-full flex-col">
          <SidebarBrand collapsed={false} />
          <SidebarNav collapsed={false} pathname={pathname} onNavigate={onCloseMobile} />
          <div className="border-t border-rail-line p-3">
            <SidebarUserFooter user={user} collapsed={false} onSignOut={onSignOut} />
          </div>
        </div>
      </Sheet>
    </>
  );
}
