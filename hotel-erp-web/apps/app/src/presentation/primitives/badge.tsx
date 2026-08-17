"use client";

import * as React from "react";
import { cn } from "@hotel-erp/utils";
import type { Variant } from "./types";

/**
 * Badge — coloured pill used for status, tags, counts.
 *
 * Variants come from the centralised {@link Variant} type. Unknown
 * values fall back to the neutral style so consumers can pass any
 * string (e.g. workflow statuses from the backend) without breaking
 * the build.
 */
export type { Variant } from "./types";

// `info` utilisait `royal-*` — un jeton jamais défini dans globals.css/
// tailwind.config.ts (même défaut que celui documenté en D-043 pour
// `gold-*`/`ink-950` : classes mortes, aucun style produit). Remplacé
// par `sky`, la famille par défaut de Tailwind déjà utilisée pour le
// même rôle dans `stat-card.tsx`.
const VARIANTS: Record<string, string> = {
  neutral: "bg-ink-100 text-ink-700 ring-1 ring-inset ring-ink-200",
  success: "bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200",
  warning: "bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200",
  danger: "bg-ruby-50 text-ruby-700 ring-1 ring-inset ring-ruby-200",
  info: "bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-200",
  gold: "bg-gold-50 text-gold-700 ring-1 ring-inset ring-gold-200",
  muted: "bg-canvas-subtle text-ink-500 ring-1 ring-inset ring-ink-200",
};

export interface BadgeProps extends React.HTMLAttributes<HTMLSpanElement> {
  variant?: Variant;
  size?: "sm" | "md";
  /** Show a coloured dot prefix (matches the variant tint). */
  dot?: boolean;
}

export function Badge({
  variant = "neutral",
  size = "sm",
  className,
  children,
  dot = false,
  ...rest
}: BadgeProps) {
  return (
    <span
      className={cn(
        "inline-flex items-center gap-1 rounded-full font-medium tracking-tight whitespace-nowrap",
        size === "sm" ? "px-2 py-0.5 text-xs" : "px-2.5 py-1 text-xs",
        VARIANTS[variant],
        className,
      )}
      {...rest}
    >
      {dot && <Dot variant={variant} />}
      {children}
    </span>
  );
}

export function Dot({ variant = "neutral" }: { variant?: Variant }) {
  return (
    <span
      aria-hidden
      className={cn(
        "inline-block h-1.5 w-1.5 rounded-full",
        variant === "success" && "bg-emerald-500",
        variant === "warning" && "bg-amber-500",
        variant === "danger" && "bg-ruby-500",
        variant === "info" && "bg-sky-500",
        variant === "neutral" && "bg-ink-400",
        variant === "muted" && "bg-ink-300",
      )}
    />
  );
}
