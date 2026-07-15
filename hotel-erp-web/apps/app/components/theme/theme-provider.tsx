"use client";

import * as React from "react";

/**
 * Theme provider — light / dark / system.
 *
 * Architecture:
 *   - The user's explicit choice (light | dark) is persisted in
 *     localStorage under the key `hotel-erp:theme`. The value
 *     `system` means "follow the OS prefers-color-scheme" and is
 *     also the default for first-time visitors.
 *   - We never set inline styles; we toggle a single class on
 *     `<html>` (`dark`). Tailwind's `dark:` variants pick it up,
 *     and so do the CSS custom properties in `app/globals.css`
 *     (which is where the hospitality palette lives).
 *   - The provider avoids a flash of incorrect theme (FOUC) on
 *     first paint: the inline script in `app/layout.tsx` runs
 *     before React hydrates and applies the same class on the
 *     server-rendered HTML.
 *
 * The hook returns:
 *   - `theme`         — the user's explicit choice
 *   - `resolvedTheme` — what is actually applied ('light' | 'dark')
 *   - `setTheme`      — change the choice
 *
 * Both `theme` and `resolvedTheme` are reactive: a media-query
 * change in 'system' mode re-resolves the resolved value.
 */

export type Theme = "light" | "dark" | "system";
export type ResolvedTheme = "light" | "dark";

const STORAGE_KEY = "hotel-erp:theme";

interface ThemeContextValue {
  theme: Theme;
  resolvedTheme: ResolvedTheme;
  setTheme: (next: Theme) => void;
  /** Cycle light → dark → system → light. Wired to the header toggle. */
  cycle: () => void;
}

const ThemeContext = React.createContext<ThemeContextValue | null>(null);

/**
 * Read the persisted choice. Falls back to 'system' on first visit
 * or on any read error (Safari private mode, etc.).
 */
function readStoredTheme(): Theme {
  if (typeof window === "undefined") return "system";
  try {
    const stored = window.localStorage.getItem(STORAGE_KEY);
    if (stored === "light" || stored === "dark" || stored === "system") {
      return stored;
    }
  } catch {
    // Ignore — localStorage may be blocked (Safari ITP, private mode).
  }
  return "system";
}

function getSystemPref(): ResolvedTheme {
  if (typeof window === "undefined") return "light";
  return window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
}

function resolve(theme: Theme): ResolvedTheme {
  return theme === "system" ? getSystemPref() : theme;
}

function applyClass(resolved: ResolvedTheme): void {
  if (typeof document === "undefined") return;
  const root = document.documentElement;
  root.classList.toggle("dark", resolved === "dark");
  // Color-scheme hint for the browser UI (scrollbars, form controls,
  // native dialogs). Keeps things consistent with the chosen theme.
  root.style.colorScheme = resolved;
}

/**
 * Inline script that runs BEFORE React hydrates, in `<head>`.
 * Prevents FOUC on the first paint and respects the user's choice
 * immediately. Kept tiny — no React, no hooks, no dependencies.
 */
export const themePreHydrationScript = `
(function () {
  try {
    var stored = window.localStorage.getItem('${STORAGE_KEY}');
    var theme = (stored === 'light' || stored === 'dark' || stored === 'system') ? stored : 'system';
    var resolved = theme === 'system'
      ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
      : theme;
    document.documentElement.classList.toggle('dark', resolved === 'dark');
    document.documentElement.style.colorScheme = resolved;
  } catch (_) {
    /* localStorage blocked — keep light default, no flash. */
  }
})();
`.trim();

export function ThemeProvider({ children }: { children: React.ReactNode }) {
  const [theme, setThemeState] = React.useState<Theme>("system");
  const [resolvedTheme, setResolvedTheme] = React.useState<ResolvedTheme>("light");

  // Read the persisted choice on mount, then resolve against the
  // current system preference. The class on <html> is already set
  // by the pre-hydration script — we only need to keep React in sync.
  React.useEffect(() => {
    const initial = readStoredTheme();
    const resolved = resolve(initial);
    setThemeState(initial);
    setResolvedTheme(resolved);
    applyClass(resolved);
  }, []);

  // Subscribe to OS-level changes while in 'system' mode. If the user
  // has explicitly chosen light or dark, the preference is ignored.
  React.useEffect(() => {
    if (typeof window === "undefined") return;
    const media = window.matchMedia("(prefers-color-scheme: dark)");
    const onChange = () => {
      setThemeState((current) => {
        if (current === "system") {
          const next = getSystemPref();
          setResolvedTheme(next);
          applyClass(next);
        }
        return current;
      });
    };
    media.addEventListener("change", onChange);
    return () => media.removeEventListener("change", onChange);
  }, []);

  const setTheme = React.useCallback((next: Theme) => {
    setThemeState(next);
    try {
      window.localStorage.setItem(STORAGE_KEY, next);
    } catch {
      /* localStorage blocked — choice won't persist, but UI still updates. */
    }
    const resolved = resolve(next);
    setResolvedTheme(resolved);
    applyClass(resolved);
  }, []);

  const cycle = React.useCallback(() => {
    setThemeState((current) => {
      const next: Theme = current === "light" ? "dark" : current === "dark" ? "system" : "light";
      try {
        window.localStorage.setItem(STORAGE_KEY, next);
      } catch {
        /* same rationale as above */
      }
      const resolved = resolve(next);
      setResolvedTheme(resolved);
      applyClass(resolved);
      return next;
    });
  }, []);

  const value = React.useMemo<ThemeContextValue>(
    () => ({ theme, resolvedTheme, setTheme, cycle }),
    [theme, resolvedTheme, setTheme, cycle],
  );

  return <ThemeContext.Provider value={value}>{children}</ThemeContext.Provider>;
}

/**
 * `useTheme()` — the single hook components should call to read or
 * change the theme. Throws if used outside a `ThemeProvider` so the
 * misuse fails loudly at the first render.
 */
export function useTheme(): ThemeContextValue {
  const ctx = React.useContext(ThemeContext);
  if (ctx === null) {
    throw new Error("useTheme() must be used inside a <ThemeProvider>.");
  }
  return ctx;
}
