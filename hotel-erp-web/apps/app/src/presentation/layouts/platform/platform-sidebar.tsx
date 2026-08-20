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
  Sparkles,
  Activity,
  Globe,
  Users,
} from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { Avatar } from "@/presentation/primitives";

interface NavItem {
  href: string;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  /** Optional badge — e.g. "Beta" or count. */
  badge?: string;
}

function buildNavSections(pendingValidationCount: number): { label: string; items: NavItem[] }[] {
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
        { href: "/platform/support", label: "Demandes de support", icon: LifeBuoy },
        { href: "/platform/team", label: "Équipe plateforme", icon: Users },
        { href: "/platform/roles", label: "Rôles & permissions", icon: ShieldCheck },
        { href: "/platform/audit-logs", label: "Journal d'audit", icon: Activity },
      ],
    },
  ];
}

export interface PlatformSidebarProps {
  collapsed: boolean;
  onToggle: () => void;
  user?: { name: string; email: string } | null;
  onSignOut?: () => void;
  /** SA-É2 (SA-10) — nombre d'établissements en attente de validation. */
  pendingValidationCount?: number;
}

export function PlatformSidebar({ collapsed, onToggle, user, onSignOut, pendingValidationCount = 0 }: PlatformSidebarProps) {
  const pathname = usePathname();
  const NAV_SECTIONS = buildNavSections(pendingValidationCount);

  return (
    <aside
      className={cn(
        "fixed inset-y-0 left-0 z-30 hidden flex-col bg-rail md:flex",
        "transition-[width] duration-300 ease-elegant",
        collapsed ? "w-[68px]" : "w-64",
      )}
      aria-label="Navigation plateforme"
    >
      {/* Brand */}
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

      {/* Nav */}
      <nav className="flex-1 overflow-y-auto py-4">
        {NAV_SECTIONS.map((section) => (
          <div key={section.label} className={cn("mb-6", collapsed && "mb-4")}>
            {!collapsed && (
              <p className="px-5 pb-2 text-[10px] font-medium uppercase tracking-[0.2em] text-rail-ink-soft">
                {section.label}
              </p>
            )}
            <ul className="space-y-0.5 px-2.5">
              {section.items.map(({ href, label, icon: Icon, badge }) => {
                const active = pathname === href || pathname.startsWith(href + "/");
                return (
                  <li key={href}>
                    <Link
                      href={href}
                      title={collapsed ? label : undefined}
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
          </div>
        ))}
      </nav>

      {/* Footer — user + collapse */}
      <div className="border-t border-rail-line p-3">
        {user && !collapsed && (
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
        )}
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
  );
}
