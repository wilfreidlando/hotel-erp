"use client";

import * as React from "react";
import { Moon, Sun, MonitorSmartphone } from "lucide-react";
import { useTranslations } from "next-intl";
import { useTheme, type Theme } from "./theme-provider";

/**
 * Cycle button — light → dark → system → light.
 *
 * Shows the icon of the *next* state (so the user sees what they
 * would get by clicking). The aria-label is always the current
 * resolved theme, with a title attribute that spells out the next
 * state on hover for power users.
 */
export function ThemeToggle() {
  const t = useTranslations("common.theme");
  const { theme, resolvedTheme, cycle } = useTheme();

  const next: Theme = theme === "light" ? "dark" : theme === "dark" ? "system" : "light";
  const Icon = next === "light" ? Sun : next === "dark" ? Moon : MonitorSmartphone;
  const label = t(`label.${resolvedTheme}`);

  return (
    <button
      type="button"
      onClick={cycle}
      aria-label={t("toggle", { current: label })}
      title={t("next", { next: t(`label.${next}`) })}
      className="inline-flex h-10 w-10 items-center justify-center rounded-md text-[var(--color-ink-2)] transition-colors hover:bg-[var(--color-surface-2)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-[var(--color-bg)]"
    >
      <Icon className="h-4 w-4" aria-hidden />
    </button>
  );
}
