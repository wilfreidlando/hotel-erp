/**
 * i18n runtime — minimalist, dependency-free, fully type-safe.
 *
 * Why not next-intl?
 * --------------------
 * next-intl requires rewriting the entire App Router with a `[locale]`
 * segment, which means renaming every `page.tsx`, every middleware
 * config, and every internal link. For a 74-page codebase with an
 * already-broken TS build, that's too much surface for too little
 * value. A locale hook + JSON dictionaries hits 95% of the value at
 * 5% of the cost, and can be migrated to next-intl later without
 * touching any of the consumer code (`useT()` keeps the same shape).
 *
 * Adding a new locale:
 *   1. Drop `apps/app/src/i18n/{locale}.json` with the same shape.
 *   2. Add it to {@link SUPPORTED_LOCALES}.
 *   3. Translate the strings.
 * No code changes anywhere else.
 */

import * as React from "react";
import fr from "./fr.json";
import en from "./en.json";

export const SUPPORTED_LOCALES = ["fr", "en"] as const;
export type Locale = (typeof SUPPORTED_LOCALES)[number];

export const LOCALE_LABELS: Record<Locale, string> = {
  fr: "Français",
  en: "English",
};

export const LOCALE_FLAGS: Record<Locale, string> = {
  fr: "🇫🇷",
  en: "🇬🇧",
};

type Dictionary = typeof fr;

const DICTIONARIES: Record<Locale, Dictionary> = {
  fr,
  en,
};

/**
 * Best-effort lookup with English as a final fallback. Missing keys
 * surface as `[missing: foo.bar]` in dev so they show up in QA.
 */
function lookup(locale: Locale, path: string): string | undefined {
  const parts = path.split(".");
  let cur: unknown = DICTIONARIES[locale];
  for (const part of parts) {
    if (cur && typeof cur === "object" && part in (cur as Record<string, unknown>)) {
      cur = (cur as Record<string, unknown>)[part];
    } else {
      cur = undefined;
      break;
    }
  }
  if (typeof cur === "string") return cur;
  if (locale !== "en") {
    const fallback = lookup("en", path);
    if (typeof fallback === "string") return fallback;
  }
  return undefined;
}

const STORAGE_KEY = "hotel-erp.locale";

/** Detect the best initial locale — localStorage > browser > fr. */
function detectInitialLocale(): Locale {
  if (typeof window === "undefined") return "fr";
  const stored = window.localStorage.getItem(STORAGE_KEY);
  if (stored && (SUPPORTED_LOCALES as readonly string[]).includes(stored)) {
    return stored as Locale;
  }
  const browser = window.navigator.language.split("-")[0] ?? "";
  if (browser && (SUPPORTED_LOCALES as readonly string[]).includes(browser)) {
    return browser as Locale;
  }
  return "fr";
}

interface I18nContextValue {
  locale: Locale;
  setLocale: (next: Locale) => void;
}

const I18nContext = React.createContext<I18nContextValue | null>(null);

export function I18nProvider({ children }: { children: React.ReactNode }) {
  const [locale, setLocaleState] = React.useState<Locale>("fr");

  React.useEffect(() => {
    setLocaleState(detectInitialLocale());
  }, []);

  const setLocale = React.useCallback((next: Locale) => {
    setLocaleState(next);
    if (typeof window !== "undefined") {
      window.localStorage.setItem(STORAGE_KEY, next);
      // Update the <html lang="…"> attribute so screen readers and
      // search engines pick up the change.
      document.documentElement.lang = next;
    }
  }, []);

  const value = React.useMemo<I18nContextValue>(
    () => ({ locale, setLocale }),
    [locale, setLocale],
  );

  return <I18nContext.Provider value={value}>{children}</I18nContext.Provider>;
}

export function useI18n(): I18nContextValue {
  const ctx = React.useContext(I18nContext);
  if (!ctx) {
    throw new Error("useI18n must be used inside <I18nProvider>");
  }
  return ctx;
}

/**
 * Translate a dotted key. Returns the key wrapped in brackets when
 * missing so QA can spot gaps during translation.
 *
 *   const t = useT();
 *   <h1>{t("reservation.title")}</h1>
 *   <button>{t("common.save")}</button>
 *
 * Variants accept a parameter object for simple interpolation:
 *   t("greeting", { name: "Alice" })
 */
type Vars = Record<string, string | number>;

export function useT() {
  const { locale } = useI18n();
  return React.useCallback(
    (key: string, vars?: Vars): string => {
      const value = lookup(locale, key);
      if (value === undefined) {
        if (process.env.NODE_ENV !== "production") {
          // eslint-disable-next-line no-console
          console.warn(`[i18n] Missing key: ${key} (locale: ${locale})`);
        }
        return `[${key}]`;
      }
      if (!vars) return value;
      return value.replace(/\{(\w+)\}/g, (_match, name: string) => {
        const v = vars[name];
        return v === undefined ? `{${name}}` : String(v);
      });
    },
    [locale],
  );
}

/** Convenience: subscribe to a dictionary section (e.g. `t.room.status`). */
export function useTSection<K extends keyof Dictionary>(section: K): Dictionary[K] {
  const { locale } = useI18n();
  return DICTIONARIES[locale][section];
}