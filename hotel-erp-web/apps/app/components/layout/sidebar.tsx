"use client";

import * as React from "react";
import Image from "next/image";
import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useTranslations } from "next-intl";
import {
  LayoutDashboard,
  Building2,
  Hotel,
  Tag,
  Users2,
  MonitorSmartphone,
  BedDouble,
  CalendarCheck,
  Settings,
  CreditCard,
  LogOut,
  Menu,
  X,
} from "lucide-react";
import { cn } from "@/lib/utils";
import { useAuth } from "@/components/auth/auth-provider";

interface NavItem {
  href: string;
  key:
    | "dashboard"
    | "establishments"
    | "groups"
    | "brands"
    | "departments"
    | "terminals"
    | "rooms"
    | "reservations"
    | "configuration"
    | "subscription"
    | "settings";
  icon: React.ComponentType<{ className?: string }>;
}

const NAV_ITEMS: NavItem[] = [
  { href: "/dashboard", key: "dashboard", icon: LayoutDashboard },
  { href: "/establishments", key: "establishments", icon: Hotel },
  { href: "/groups", key: "groups", icon: Building2 },
  { href: "/brands", key: "brands", icon: Tag },
  { href: "/departments", key: "departments", icon: Users2 },
  { href: "/terminals", key: "terminals", icon: MonitorSmartphone },
  { href: "/rooms", key: "rooms", icon: BedDouble },
  { href: "/reservations", key: "reservations", icon: CalendarCheck },
  { href: "/configuration", key: "configuration", icon: Settings },
  { href: "/subscription", key: "subscription", icon: CreditCard },
  { href: "/settings", key: "settings", icon: Settings },
];

export function Sidebar() {
  const t = useTranslations("nav");
  const tc = useTranslations("common");
  const tapp = useTranslations("app");
  const pathname = usePathname();
  const router = useRouter();
  const { clearSession, user } = useAuth();
  const [mobileOpen, setMobileOpen] = React.useState(false);

  const onLogout = React.useCallback(async () => {
    setMobileOpen(false);
    await clearSession();
    router.push("/login");
  }, [clearSession, router]);

  return (
    <>
      {/* Mobile trigger */}
      <button
        type="button"
        className="fixed left-4 top-4 z-40 rounded-md border border-[var(--color-border)] bg-white p-2 shadow-sm md:hidden"
        onClick={() => setMobileOpen((o) => !o)}
        aria-label={mobileOpen ? tc("closeMenu") : tc("openMenu")}
        aria-expanded={mobileOpen}
      >
        {mobileOpen ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
      </button>

      {/* Backdrop on mobile */}
      {mobileOpen && (
        <div
          className="fixed inset-0 z-30 bg-black/40 md:hidden"
          onClick={() => setMobileOpen(false)}
          aria-hidden
        />
      )}

      <aside
        className={cn(
          "fixed inset-y-0 left-0 z-30 flex w-64 flex-col border-r bg-white transition-transform",
          "md:translate-x-0",
          mobileOpen ? "translate-x-0" : "-translate-x-full md:translate-x-0",
        )}
        style={{ borderColor: "var(--color-border)" }}
        aria-label={tc("mainNav")}
      >
        {/* Logo + wordmark */}
        <div className="flex h-16 items-center gap-3 border-b px-5" style={{ borderColor: "var(--color-border)" }}>
          <Image
            src="/logo.svg"
            alt={tapp("name") + " logo"}
            width={32}
            height={32}
            className="h-8 w-8"
            priority
          />
          <span className="font-serif text-base font-semibold tracking-tight" style={{ color: "var(--color-ink)" }}>
            {tapp("name")}
          </span>
        </div>

        {/* Nav */}
        <nav className="flex-1 overflow-y-auto p-3">
          <ul className="flex flex-col gap-0.5">
            {NAV_ITEMS.map(({ href, key, icon: Icon }) => {
              const active = pathname === href || pathname.startsWith(href + "/");
              return (
                <li key={href} className="relative">
                  {active && (
                    <span
                      aria-hidden
                      className="absolute left-0 top-1/2 h-6 w-[3px] -translate-y-1/2 rounded-r"
                      style={{ backgroundColor: "var(--color-accent)" }}
                    />
                  )}
                  <Link
                    href={href}
                    onClick={() => setMobileOpen(false)}
                    className={cn(
                      "flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors",
                      active ? "" : "hover:bg-[var(--color-surface-2)]",
                    )}
                    style={
                      active
                        ? {
                            backgroundColor: "var(--color-accent-soft)",
                            color: "var(--color-accent-hover)",
                          }
                        : { color: "var(--color-ink-2)" }
                    }
                    aria-current={active ? "page" : undefined}
                  >
                    <Icon
                      className="h-4 w-4"
                      style={{
                        color: active
                          ? "var(--color-accent)"
                          : "var(--color-ink-3)",
                      }}
                    />
                    {t(key)}
                  </Link>
                </li>
              );
            })}
          </ul>
        </nav>

        {/* Footer: user + logout */}
        <div className="border-t p-3" style={{ borderColor: "var(--color-border)" }}>
          {user && (
            <div
              className="mb-2 truncate rounded-md px-3 py-2 text-xs"
              style={{
                backgroundColor: "var(--color-surface-2)",
                color: "var(--color-ink-2)",
              }}
              title={user.email}
            >
              <div className="font-medium" style={{ color: "var(--color-ink)" }}>
                {user.name ?? user.email}
              </div>
              <div className="truncate">{user.email}</div>
            </div>
          )}
          <button
            type="button"
            onClick={onLogout}
            className="flex w-full items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-[var(--color-surface-2)]"
            style={{ color: "var(--color-ink-2)" }}
          >
            <LogOut className="h-4 w-4" style={{ color: "var(--color-ink-3)" }} />
            {t("logout")}
          </button>
        </div>
      </aside>
    </>
  );
}
