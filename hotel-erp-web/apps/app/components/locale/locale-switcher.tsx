"use client";

import * as React from "react";
import { useLocale, useTranslations } from "next-intl";
import { useRouter } from "next/navigation";
import { Globe, Check, ChevronDown } from "lucide-react";
import { locales, LOCALE_COOKIE, type AppLocale } from "@/i18n/request";
import { cn } from "@/lib/utils";

/**
 * Locale switcher — appears in the header.
 *
 * Strategy: write the choice to a `NEXT_LOCALE` cookie that
 * `i18n/request.ts` reads server-side, then trigger a soft refresh
 * so server components re-render with the new locale.
 *
 * No URL prefix is used (paths are unprefixed today — see the
 * comment in `i18n/request.ts`). The cookie is the single source of
 * truth for the active locale.
 */
export function LocaleSwitcher() {
  const t = useTranslations("common.locale");
  const currentLocale = useLocale() as AppLocale;
  const router = useRouter();
  const [open, setOpen] = React.useState(false);
  const containerRef = React.useRef<HTMLDivElement | null>(null);

  // Close on outside click / Escape.
  React.useEffect(() => {
    if (!open) return;
    const onClick = (e: MouseEvent) => {
      if (!containerRef.current?.contains(e.target as Node)) {
        setOpen(false);
      }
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

  const switchTo = React.useCallback(
    (next: AppLocale) => {
      if (next === currentLocale) {
        setOpen(false);
        return;
      }
      // Persist the choice in a cookie read by the next request.
      document.cookie = `${LOCALE_COOKIE}=${next};path=/;max-age=${60 * 60 * 24 * 365};samesite=lax`;
      setOpen(false);
      // Trigger a server re-render with the new locale.
      router.refresh();
    },
    [currentLocale, router],
  );

  return (
    <div ref={containerRef} className="relative">
      <button
        type="button"
        onClick={() => setOpen((o) => !o)}
        aria-haspopup="listbox"
        aria-expanded={open}
        aria-label={t}
        className="inline-flex h-10 w-10 items-center justify-center rounded-md text-[var(--color-ink-2)] transition-colors hover:bg-[var(--color-surface-2)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-[var(--color-bg)]"
      >
        <Globe className="h-4 w-4" aria-hidden />
        <ChevronDown
          className={cn("ml-1 h-3 w-3 transition-transform", open && "rotate-180")}
          aria-hidden
        />
      </button>
      {open && (
        <ul
          role="listbox"
          aria-label={t}
          className="absolute right-0 z-50 mt-2 w-44 overflow-hidden rounded-md border bg-[var(--color-surface)] py-1 text-sm shadow-elevated"
          style={{ borderColor: "var(--color-border)" }}
        >
          {locales.map((loc) => {
            const isCurrent = loc === currentLocale;
            return (
              <li key={loc}>
                <button
                  type="button"
                  role="option"
                  aria-selected={isCurrent}
                  onClick={() => switchTo(loc)}
                  className={cn(
                    "flex w-full items-center justify-between gap-2 px-3 py-2 text-left transition-colors",
                    isCurrent
                      ? "bg-[var(--color-accent-soft)] text-[var(--color-accent-hover)]"
                      : "text-[var(--color-ink-2)] hover:bg-[var(--color-surface-2)]",
                  )}
                >
                  <span>{t(loc)}</span>
                  {isCurrent && <Check className="h-4 w-4" style={{ color: "var(--color-accent)" }} aria-hidden />}
                </button>
              </li>
            );
          })}
        </ul>
      )}
    </div>
  );
}
