"use client";

import * as React from "react";
import { Languages } from "lucide-react";
import {
  LOCALE_FLAGS,
  LOCALE_LABELS,
  SUPPORTED_LOCALES,
  useI18n,
  type Locale,
} from "./i18n";

/**
 * LanguageSwitcher — dropdown to swap between supported locales.
 * Persists the choice in localStorage so the operator's preference
 * survives a page reload.
 */
export function LanguageSwitcher({ compact = false }: { compact?: boolean }) {
  const { locale, setLocale } = useI18n();
  const [open, setOpen] = React.useState(false);
  const ref = React.useRef<HTMLDivElement | null>(null);

  React.useEffect(() => {
    if (!open) return;
    const onClickAway = (e: MouseEvent): void => {
      if (ref.current && !ref.current.contains(e.target as Node)) {
        setOpen(false);
      }
    };
    document.addEventListener("mousedown", onClickAway);
    return () => document.removeEventListener("mousedown", onClickAway);
  }, [open]);

  return (
    <div ref={ref} className="relative">
      <button
        type="button"
        onClick={() => setOpen(!open)}
        aria-haspopup="listbox"
        aria-expanded={open}
        className={`inline-flex items-center gap-2 rounded-md border border-ink-200 bg-canvas px-3 py-1.5 text-sm font-medium text-ink-700 transition-colors hover:bg-canvas-subtle ${
          compact ? "min-w-0" : ""
        }`}
      >
        <Languages className="h-3.5 w-3.5" />
        <span aria-hidden>{LOCALE_FLAGS[locale]}</span>
        <span>{LOCALE_LABELS[locale]}</span>
      </button>

      {open && (
        <ul
          role="listbox"
          className="absolute right-0 top-full z-50 mt-1 w-44 overflow-hidden rounded-md border border-ink-200 bg-canvas shadow-elevated"
        >
          {SUPPORTED_LOCALES.map((loc: Locale) => (
            <li key={loc}>
              <button
                type="button"
                role="option"
                aria-selected={loc === locale}
                onClick={() => {
                  setLocale(loc);
                  setOpen(false);
                }}
                className={`flex w-full items-center gap-2 px-3 py-2 text-left text-sm transition-colors hover:bg-canvas-subtle ${
                  loc === locale
                    ? "bg-gold-50 font-medium text-gold-700"
                    : "text-ink-700"
                }`}
              >
                <span aria-hidden>{LOCALE_FLAGS[loc]}</span>
                <span>{LOCALE_LABELS[loc]}</span>
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}