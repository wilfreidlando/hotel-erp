"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { useTranslations } from "next-intl";
import { Bell, Search, LogOut } from "lucide-react";
import { Button } from "@/components/ui/button";
import { useAuth } from "@/components/auth/auth-provider";
import { initials } from "@/lib/utils";
import { ThemeToggle } from "@/components/theme/theme-toggle";
import { LocaleSwitcher } from "@/components/locale/locale-switcher";
import { UserMenu } from "@/components/layout/user-menu";

export function Header() {
  const t = useTranslations("nav");
  const tc = useTranslations("common");
  const router = useRouter();
  const { user, clearSession } = useAuth();

  const onLogout = React.useCallback(async () => {
    await clearSession();
    router.push("/login");
  }, [clearSession, router]);

  return (
    <header
      className="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 border-b bg-[var(--color-surface)] px-4 pl-16 md:px-6"
      style={{ borderColor: "var(--color-border)" }}
    >
      <div className="flex flex-1 items-center gap-2">
        <div className="relative w-full max-w-md">
          <Search
            className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2"
            style={{ color: "var(--color-ink-3)" }}
          />
          <input
            type="search"
            placeholder={tc("searchPlaceholder")}
            aria-label={tc("globalSearch")}
            className="h-10 w-full rounded-md border pl-9 pr-3 text-sm focus:outline-none focus:ring-2"
            style={{
              borderColor: "var(--color-border)",
              backgroundColor: "var(--color-surface-2)",
              color: "var(--color-ink)",
            }}
          />
        </div>
      </div>
      <div className="flex items-center gap-1">
        <LocaleSwitcher />
        <Button variant="ghost" size="icon" aria-label={tc("notifications")}>
          <Bell className="h-4 w-4" />
        </Button>
        <ThemeToggle />
        {user ? (
          <UserMenu user={user} onLogout={onLogout} />
        ) : (
          <Button variant="ghost" size="icon" onClick={onLogout} aria-label={t("logout")}>
            <LogOut className="h-4 w-4" />
          </Button>
        )}
      </div>
    </header>
  );
}
