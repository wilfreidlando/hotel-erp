"use client";

import * as React from "react";

export type ThemeChoice = "light" | "dark" | "system";

const STORAGE_KEY = "hotel-erp:theme";

/**
 * Bascule de thème partagée — D-043 (Direction visuelle « Maison »).
 *
 * Écart trouvé le 9 août 2026 : `Topbar` et `PlatformShell` posaient
 * chacun leur propre `useState` local et togglaient une classe
 * `.dark` sur `<html>` — un jeton que ni `tailwind.config.ts`
 * (`darkMode: '[data-theme="dark"]'`) ni `globals.css` ne lisent.
 * Le bouton « mode sombre » ne changeait donc jamais rien. Corrigé en
 * un seul hook, posant réellement `data-theme` et persistant le choix.
 *
 * Trois états, pas deux : "system" ne pose aucun attribut (le CSS
 * suit `prefers-color-scheme`) ; "light"/"dark" posent `data-theme`
 * explicitement et gagnent sur la préférence système.
 */
export function useTheme(): {
  choice: ThemeChoice;
  resolved: "light" | "dark";
  setChoice: (choice: ThemeChoice) => void;
} {
  const [choice, setChoiceState] = React.useState<ThemeChoice>("system");
  const [systemDark, setSystemDark] = React.useState(false);

  React.useEffect(() => {
    const stored = window.localStorage.getItem(STORAGE_KEY);
    if (stored === "light" || stored === "dark" || stored === "system") {
      setChoiceState(stored);
    }
    const mq = window.matchMedia("(prefers-color-scheme: dark)");
    setSystemDark(mq.matches);
    const onChange = (e: MediaQueryListEvent): void => setSystemDark(e.matches);
    mq.addEventListener("change", onChange);
    return () => mq.removeEventListener("change", onChange);
  }, []);

  React.useEffect(() => {
    const root = document.documentElement;
    if (choice === "system") {
      root.removeAttribute("data-theme");
    } else {
      root.setAttribute("data-theme", choice);
    }
  }, [choice]);

  const setChoice = React.useCallback((next: ThemeChoice) => {
    setChoiceState(next);
    window.localStorage.setItem(STORAGE_KEY, next);
  }, []);

  const resolved = choice === "system" ? (systemDark ? "dark" : "light") : choice;

  return { choice, resolved, setChoice };
}
