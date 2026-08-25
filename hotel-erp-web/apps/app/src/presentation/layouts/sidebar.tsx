"use client";

/**
 * Sidebar — primary navigation rail of the backoffice shell.
 *
 * Two-level navigation: a section can declare a flat list of items, or
 * a sub-menu (children that are hidden until expanded). The active
 * child auto-expands its parent so the user always sees where they
 * are.
 *
 * Icons are statically imported from `lucide-react` to keep the JSX
 * tree-shakable — `dynamic(() => import('lucide-react/...'))` is overkill
 * for the ~20 icons we use.
 */

import * as React from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  LayoutDashboard,
  CalendarCheck,
  Handshake,
  BarChart3,
  BedDouble,
  LayoutGrid,
  Brush,
  Map as MapIcon,
  Hotel,
  Wrench,
  Coffee,
  Utensils,
  Package,
  Truck,
  FolderTree,
  Wallet,
  Building2,
  Sliders,
  Users,
  BookOpen,
  LifeBuoy,
  Receipt,
  Settings as SettingsIcon,
  ClipboardList,
  FileText,
  CreditCard,
  Tag,
  Boxes,
  ArrowRightLeft,
  AlertCircle,
  ChevronDown,
  ChevronRight,
  ScrollText,
  ClipboardCheck,
  TruckIcon,
  Star,
  TrendingUp,
} from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { Avatar } from "@/presentation/primitives";
import { Sheet } from "@/presentation/primitives/sheet";

interface NavItem {
  href: string;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  /** Optional explanatory tooltip — shown on hover. */
  description?: string;
}

interface NavSubMenu {
  kind: "submenu";
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  children: NavItem[];
  description?: string;
}

interface NavLeaf {
  kind: "leaf";
  href: string;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  description?: string;
}

type NavEntry = NavSubMenu | NavLeaf;

interface NavSection {
  label: string;
  items: NavEntry[];
}

const NAV_SECTIONS: NavSection[] = [
  {
    label: "Pilotage",
    items: [
      { kind: "leaf", href: "/dashboard", label: "Tableau de bord", icon: LayoutDashboard, description: "Vue d'ensemble : occupation, CA, alertes du jour." },
      { kind: "leaf", href: "/reservations", label: "Réservations", icon: CalendarCheck, description: "Planning des séjours, arrivées et départs." },
      { kind: "leaf", href: "/partners", label: "Partenaires", icon: Handshake, description: "Agences, tours-opérateurs, contrats corporate." },
      { kind: "leaf", href: "/pricing", label: "Tarification", icon: TrendingUp, description: "Plans tarifaires, prix plancher, codes promo, règles de rendement." },
      { kind: "leaf", href: "/bi", label: "Indicateurs (BI)", icon: BarChart3, description: "Tableaux de bord analytiques, comparatifs inter-établissements." },
    ],
  },
  {
    label: "Hébergement",
    items: [
      { kind: "leaf", href: "/rooms", label: "Chambres", icon: BedDouble, description: "Catalogue des chambres, caractéristiques, statut." },
      { kind: "leaf", href: "/rooms/rack", label: "Plan des chambres", icon: LayoutGrid, description: "Vue calendrier des chambres par date." },
      { kind: "leaf", href: "/rooms/cleaning", label: "Tableau de ménage", icon: Brush, description: "Tâches housekeeping, auto-inspection." },
      { kind: "leaf", href: "/rooms/cartography", label: "Cartographie", icon: MapIcon, description: "Plans d'étage et localisation des chambres." },
      { kind: "leaf", href: "/categories", label: "Catégories", icon: Hotel, description: "Catégories de chambres et tarifs associés." },
      { kind: "leaf", href: "/housekeeping", label: "Housekeeping", icon: Brush, description: "Suivi des tâches de nettoyage et inspections." },
      { kind: "leaf", href: "/maintenance", label: "Maintenance", icon: Wrench, description: "Tickets d'intervention et pannes équipements." },
    ],
  },
  {
    label: "Restauration",
    items: [
      { kind: "leaf", href: "/pos", label: "Restaurant / Bar", icon: Coffee, description: "Caisse POS, plan de salle, encaissements." },
      { kind: "leaf", href: "/services", label: "Room service & Spa", icon: Utensils, description: "Room service, spa, mini-bar." },
    ],
  },
  {
    label: "Relation client",
    items: [
      { kind: "leaf", href: "/guests", label: "Clients", icon: Users, description: "Fiches clients, préférences, fidélité." },
      { kind: "leaf", href: "/reputation", label: "Réputation & avis", icon: Star, description: "Notes, avis en ligne, NPS." },
      { kind: "leaf", href: "/complaints", label: "Réclamations", icon: AlertCircle, description: "Suivi des réclamations et résolutions." },
    ],
  },
  {
    label: "Stocks & Achats",
    items: [
      {
        kind: "submenu",
        label: "Stocks",
        icon: Boxes,
        description: "Articles, niveaux par entrepôt, mouvements.",
        children: [
          { href: "/inventory", label: "Tableau de bord", icon: LayoutDashboard, description: "Valorisation, alertes seuil, sessions d'inventaire en cours." },
          { href: "/inventory/items", label: "Articles", icon: Package, description: "Catalogue produits et services (SKU, prix, seuils)." },
          { href: "/inventory/movements", label: "Mouvements", icon: ScrollText, description: "Journal append-only des entrées, sorties, ajustements." },
          { href: "/inventory/warehouses", label: "Entrepôts", icon: Building2, description: "Lieux de stockage, types (cuisine, bar, technique…)." },
          { href: "/inventory/transfers", label: "Transferts", icon: ArrowRightLeft, description: "Mouvements entre entrepôts de même type." },
          { href: "/inventory/inventory-counts", label: "Inventaires", icon: ClipboardCheck, description: "Sessions de comptage physique et écarts." },
          { href: "/inventory/categories", label: "Catégories articles", icon: FolderTree, description: "Taxonomie à 2 niveaux (catégorie + sous-catégorie)." },
        ],
      },
      {
        kind: "submenu",
        label: "Approvisionnements",
        icon: TruckIcon,
        description: "Fournisseurs, demandes d'achat, réceptions, factures.",
        children: [
          { href: "/purchasing/suppliers", label: "Fournisseurs", icon: Building2, description: "Annuaire fournisseurs, conditions, RIB." },
          { href: "/purchasing/requests", label: "Demandes d'achat", icon: ClipboardList, description: "Bons de demande internes, validations hiérarchiques." },
          { href: "/purchasing/orders", label: "Bons de commande", icon: FileText, description: "Commandes fournisseurs, suivi des accusés." },
          { href: "/purchasing/receipts", label: "Réceptions", icon: Truck, description: "Bons de livraison, écritures de stock (PURCHASE_RECEIPT)." },
          { href: "/purchasing/invoices", label: "Factures fournisseurs", icon: Receipt, description: "Factures reçues, rapprochement 3 voies, règlements." },
        ],
      },
    ],
  },
  {
    label: "Caisse",
    items: [
      { kind: "leaf", href: "/cash", label: "Sessions de caisse", icon: Wallet, description: "Ouverture / fermeture de caisse, fond de roulement." },
      { kind: "leaf", href: "/cash/movements", label: "Mouvements de caisse", icon: CreditCard, description: "Encaissements, décaissements, transferts de fonds." },
    ],
  },
  {
    label: "Établissement",
    items: [
      { kind: "leaf", href: "/establishments/setup", label: "Mise en service", icon: Sliders, description: "Configuration initiale de l'établissement." },
      { kind: "leaf", href: "/configuration", label: "Configuration", icon: SettingsIcon, description: "Politiques, taxes, modèles de documents." },
      { kind: "leaf", href: "/terminals", label: "Terminaux", icon: Tag, description: "Tablettes, POS, enrolment et révocation." },
    ],
  },
  {
    label: "Personnel",
    items: [
      { kind: "leaf", href: "/account", label: "Mon compte", icon: Users, description: "Profil, langue, sécurité." },
      { kind: "leaf", href: "/departments", label: "Départements", icon: Building2, description: "Organisation interne et chefs de service." },
    ],
  },
  {
    label: "Aide",
    items: [
      { kind: "leaf", href: "/support", label: "Support", icon: LifeBuoy, description: "Tickets d'assistance, journal support." },
      { kind: "leaf", href: "/audit-logs", label: "Journal d'audit", icon: BookOpen, description: "Toutes les actions sensibles, qui/quand/où." },
    ],
  },
];

interface SidebarProps {
  collapsed: boolean;
  onToggle: () => void;
  user: { name: string; email: string };
  onSignOut: () => void;
  mobileOpen: boolean;
  onCloseMobile: () => void;
}

export function Sidebar({
  collapsed,
  onToggle,
  user,
  onSignOut,
  mobileOpen,
  onCloseMobile,
}: SidebarProps) {
  const pathname = usePathname() ?? "";
  const isActive = (href: string) =>
    pathname === href || pathname.startsWith(href + "/");

  // Auto-expand a submenu when one of its children is active.
  const initialExpanded = React.useMemo(() => {
    const expanded: Record<string, boolean> = {};
    for (const section of NAV_SECTIONS) {
      for (const entry of section.items) {
        if (entry.kind === "submenu") {
          expanded[entry.label] = entry.children.some((c) => isActive(c.href));
        }
      }
    }
    return expanded;
  }, [pathname]);

  const [expanded, setExpanded] = React.useState<Record<string, boolean>>(initialExpanded);

  React.useEffect(() => {
    setExpanded((prev) => {
      const next = { ...prev };
      for (const section of NAV_SECTIONS) {
        for (const entry of section.items) {
          if (entry.kind === "submenu" && entry.children.some((c) => isActive(c.href))) {
            next[entry.label] = true;
          }
        }
      }
      return next;
    });
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [pathname]);

  const toggle = (label: string) =>
    setExpanded((prev) => ({ ...prev, [label]: !prev[label] }));

  const navContent = (
    <nav
      aria-label="Navigation principale"
      className="flex h-full flex-col overflow-y-auto"
    >
      <ul className="flex-1 space-y-4 p-3" role="list">
        {NAV_SECTIONS.map((section) => (
          <li key={section.label}>
            {!collapsed && (
              <p className="px-2 pb-1.5 text-[10px] font-medium uppercase tracking-[0.2em] text-ink-400">
                {section.label}
              </p>
            )}
            <ul className="space-y-0.5" role="list">
              {section.items.map((entry) => {
                if (entry.kind === "leaf") {
                  return (
                    <NavLeafLink
                      key={entry.href}
                      href={entry.href}
                      label={entry.label}
                      icon={entry.icon}
                      description={entry.description}
                      active={isActive(entry.href)}
                      collapsed={collapsed}
                    />
                  );
                }
                return (
                  <NavSubmenuGroup
                    key={entry.label}
                    label={entry.label}
                    icon={entry.icon}
                    description={entry.description}
                    children={entry.children}
                    active={(href) => isActive(href)}
                    collapsed={collapsed}
                    expanded={expanded[entry.label] ?? false}
                    onToggle={() => toggle(entry.label)}
                  />
                );
              })}
            </ul>
          </li>
        ))}
      </ul>

      <div className="border-t border-ink-100 p-3">
        {!collapsed && (
          <div className="flex items-center gap-2 rounded-md bg-canvas-subtle p-2">
            <Avatar size="sm" name={user.name} />
            <div className="min-w-0 flex-1">
              <p className="truncate text-xs font-medium text-ink-900">{user.name}</p>
              <p className="truncate text-[10px] text-ink-500">{user.email}</p>
            </div>
            <button
              type="button"
              onClick={onSignOut}
              className="rounded-md px-2 py-1 text-xs text-ink-500 hover:bg-canvas hover:text-ink-900"
            >
              Quitter
            </button>
          </div>
        )}
        <button
          type="button"
          onClick={onToggle}
          aria-label={collapsed ? "Étendre la navigation" : "Réduire la navigation"}
          className="mt-2 hidden w-full items-center justify-center rounded-md bg-canvas-subtle px-3 py-1.5 text-xs text-ink-500 hover:bg-canvas hover:text-ink-900 md:flex"
        >
          {collapsed ? "›" : "‹ Réduire"}
        </button>
      </div>
    </nav>
  );

  return (
    <>
      {/* Desktop rail */}
      <aside
        className={cn(
          "hidden shrink-0 border-r border-line bg-paper transition-[width] duration-300 ease-elegant md:block",
          collapsed ? "md:w-[68px]" : "md:w-64",
        )}
      >
        {navContent}
      </aside>

      {/* Mobile sheet */}
      <Sheet open={mobileOpen} onClose={onCloseMobile} side="left">
        <div className="h-full w-64 bg-paper">{navContent}</div>
      </Sheet>
    </>
  );
}

interface NavLeafLinkProps {
  href: string;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  description?: string;
  active: boolean;
  collapsed: boolean;
}

function NavLeafLink({ href, label, icon: Icon, description, active, collapsed }: NavLeafLinkProps) {
  const linkClass = cn(
    "group relative flex items-center gap-2 rounded-md px-2.5 py-1.5 text-sm transition-colors",
    active
      ? "bg-ink-900 text-gold-500"
      : "text-ink-700 hover:bg-canvas-subtle hover:text-ink-900",
  );
  return (
    <li>
      <Link
        href={href}
        title={description}
        className={linkClass}
        aria-current={active ? "page" : undefined}
      >
        <Icon className="h-4 w-4 shrink-0" />
        {!collapsed && <span className="truncate">{label}</span>}
        {/* Tooltip on hover for collapsed state — show description. */}
        {collapsed && description && (
          <span
            role="tooltip"
            className="pointer-events-none absolute left-full top-1/2 z-50 ml-2 -translate-y-1/2 whitespace-nowrap rounded-md bg-ink-900 px-2 py-1 text-xs text-canvas opacity-0 shadow-elevated transition-opacity group-hover:opacity-100"
          >
            {description}
          </span>
        )}
      </Link>
    </li>
  );
}

interface NavSubmenuGroupProps {
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  description?: string;
  children: NavItem[];
  active: (href: string) => boolean;
  collapsed: boolean;
  expanded: boolean;
  onToggle: () => void;
}

function NavSubmenuGroup({
  label,
  icon: Icon,
  description,
  children,
  active,
  collapsed,
  expanded,
  onToggle,
}: NavSubmenuGroupProps) {
  const hasActive = children.some((c) => active(c.href));
  return (
    <li>
      <div className="group relative">
        <button
          type="button"
          onClick={onToggle}
          title={description}
          aria-expanded={expanded}
          className={cn(
            "flex w-full items-center gap-2 rounded-md px-2.5 py-1.5 text-sm transition-colors",
            hasActive
              ? "text-ink-900"
              : "text-ink-700 hover:bg-canvas-subtle hover:text-ink-900",
          )}
        >
          <Icon className="h-4 w-4 shrink-0" />
          {!collapsed && (
            <>
              <span className="flex-1 truncate text-left">{label}</span>
              {expanded ? (
                <ChevronDown className="h-3.5 w-3.5 shrink-0" />
              ) : (
                <ChevronRight className="h-3.5 w-3.5 shrink-0" />
              )}
            </>
          )}
          {collapsed && description && (
            <span
              role="tooltip"
              className="pointer-events-none absolute left-full top-1/2 z-50 ml-2 -translate-y-1/2 whitespace-nowrap rounded-md bg-ink-900 px-2 py-1 text-xs text-canvas opacity-0 shadow-elevated transition-opacity group-hover:opacity-100"
            >
              {description}
            </span>
          )}
        </button>
      </div>
      {!collapsed && expanded && (
        <ul className="mt-1 ml-4 space-y-0.5 border-l border-ink-100 pl-2" role="list">
          {children.map((child) => (
            <li key={child.href}>
              <Link
                href={child.href}
                title={child.description}
                aria-current={active(child.href) ? "page" : undefined}
                className={cn(
                  "flex items-center gap-2 rounded-md px-2.5 py-1.5 text-sm transition-colors",
                  active(child.href)
                    ? "bg-ink-900 text-gold-500"
                    : "text-ink-700 hover:bg-canvas-subtle hover:text-ink-900",
                )}
              >
                <child.icon className="h-3.5 w-3.5 shrink-0" />
                <span className="truncate">{child.label}</span>
              </Link>
            </li>
          ))}
        </ul>
      )}
    </li>
  );
}

// Keep these imports re-exported for backward compatibility.
export { ChevronDown, ChevronRight };