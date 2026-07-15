"use client";

import * as React from "react";
import { LogOut, ChevronDown, User as UserIcon } from "lucide-react";
import { useTranslations } from "next-intl";
import { initials } from "@/lib/utils";
import { cn } from "@/lib/utils";

/**
 * User menu — avatar + chevron, click opens a small dropdown with
 * the user's identity and a logout action.
 *
 * Why a custom dropdown (not a `<select>` or a library):
 *   - The control surfaces a non-selectable avatar, so the semantics
 *     are button + popover, not form-control.
 *   - The action set is tiny (just logout for now) — a library would
 *     be overkill.
 */
export interface UserMenuProps {
  user: { name?: string | null; email: string };
  onLogout: () => void;
}

export function UserMenu({ user, onLogout }: UserMenuProps) {
  const t = useTranslations("nav");
  const tc = useTranslations("common");
  const [open, setOpen] = React.useState(false);
  const containerRef = React.useRef<HTMLDivElement | null>(null);

  React.useEffect(() => {
    if (!open) return;
    const onClick = (e: MouseEvent) => {
      if (!containerRef.current?.contains(e.target as Node)) setOpen(false);
    };
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") setOpen(false);
    };
    document.addEventListener("mousedown", onClick);
    document.addEventListener("keydown", onKey);
    return () => {
      document.removeEventListener("mousedown", onClick);
      document.removeEventListener("keydown", onKey);
    };
  }, [open]);

  const display = user.name ?? user.email;

  return (
    <div ref={containerRef} className="relative ml-2">
      <button
        type="button"
        onClick={() => setOpen((o) => !o)}
        aria-haspopup="menu"
        aria-expanded={open}
        aria-label={tc("userMenu", { defaultMessage: "User menu" })}
        className={cn(
          "inline-flex h-10 items-center gap-2 rounded-md px-2 text-sm transition-colors",
          "hover:bg-[var(--color-surface-2)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-[var(--color-bg)]",
        )}
      >
        <span
          className="flex h-8 w-8 items-center justify-center rounded-full text-xs font-semibold"
          style={{
            backgroundColor: "var(--color-accent-soft)",
            color: "var(--color-accent-hover)",
          }}
          aria-hidden
        >
          {initials(display)}
        </span>
        <span className="hidden max-w-[10rem] truncate lg:inline" style={{ color: "var(--color-ink-2)" }}>
          {display}
        </span>
        <ChevronDown
          className={cn("h-3 w-3 transition-transform", open && "rotate-180")}
          aria-hidden
        />
      </button>
      {open && (
        <div
          role="menu"
          className="absolute right-0 z-50 mt-2 w-56 overflow-hidden rounded-md border bg-[var(--color-surface)] shadow-elevated"
          style={{ borderColor: "var(--color-border)" }}
        >
          <div
            className="border-b px-3 py-2"
            style={{ borderColor: "var(--color-border)" }}
          >
            <div className="flex items-center gap-2 text-sm" style={{ color: "var(--color-ink)" }}>
              <UserIcon className="h-4 w-4" style={{ color: "var(--color-ink-3)" }} aria-hidden />
              <span className="truncate font-medium">{display}</span>
            </div>
            <p className="mt-0.5 truncate pl-6 text-xs" style={{ color: "var(--color-ink-3)" }}>
              {user.email}
            </p>
          </div>
          <button
            type="button"
            role="menuitem"
            onClick={() => {
              setOpen(false);
              onLogout();
            }}
            className="flex w-full items-center gap-2 px-3 py-2 text-left text-sm transition-colors hover:bg-[var(--color-surface-2)]"
            style={{ color: "var(--color-ink-2)" }}
          >
            <LogOut className="h-4 w-4" aria-hidden />
            {t("logout")}
          </button>
        </div>
      )}
    </div>
  );
}
