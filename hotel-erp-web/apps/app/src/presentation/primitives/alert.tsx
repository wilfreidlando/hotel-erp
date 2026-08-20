"use client";

import * as React from "react";
import { cn } from "@hotel-erp/utils";
import { AlertCircle, AlertTriangle, CheckCircle2, Info } from "lucide-react";
import type { Variant } from "./types";

/**
 * Alert — inline banner for warnings, errors, info, or success.
 *
 * Use for in-page messages (validation feedback, missing prerequisites,
 * confirmation notices). For toast notifications, use `useToast`.
 *
 * Tone (from the design system):
 *   - danger  → action bloquante, refus, échec
 *   - warning → attention requise mais non bloquante
 *   - info    → information utile
 *   - success → confirmation positive
 *   - neutral → message contextuel sans gravité
 *
 * The role is set to `alert` for danger/warning so screen readers
 * announce the message; for info/success it's `status` (polite).
 */
export interface AlertProps extends React.HTMLAttributes<HTMLDivElement> {
  tone?: Extract<Variant, "danger" | "warning" | "info" | "success" | "neutral">;
  title?: string;
  description?: React.ReactNode;
  icon?: React.ReactNode;
  action?: React.ReactNode;
  onDismiss?: () => void;
}

const TONES = {
  danger: {
    container: "border-ruby-200 bg-ruby-50/60",
    icon: "text-ruby-600",
    title: "text-ruby-900",
    body: "text-ruby-800",
    role: "alert",
    glyph: AlertCircle,
  },
  warning: {
    container: "border-amber-200 bg-amber-50/60",
    icon: "text-amber-600",
    title: "text-amber-900",
    body: "text-amber-800",
    role: "alert",
    glyph: AlertTriangle,
  },
  info: {
    container: "border-sky-200 bg-sky-50/60",
    icon: "text-sky-600",
    title: "text-sky-900",
    body: "text-sky-800",
    role: "status",
    glyph: Info,
  },
  success: {
    container: "border-emerald-200 bg-emerald-50/60",
    icon: "text-emerald-600",
    title: "text-emerald-900",
    body: "text-emerald-800",
    role: "status",
    glyph: CheckCircle2,
  },
  neutral: {
    container: "border-line bg-canvas-subtle/60",
    icon: "text-ink-500",
    title: "text-ink-900",
    body: "text-ink-700",
    role: "status",
    glyph: Info,
  },
} as const;

export function Alert({
  tone = "neutral",
  title,
  description,
  icon,
  action,
  onDismiss,
  className,
  children,
  ...rest
}: AlertProps) {
  const toneStyle = TONES[tone];
  const Glyph = toneStyle.glyph;

  return (
    <div
      role={toneStyle.role}
      className={cn(
        "flex items-start gap-3 rounded-lg border px-4 py-3",
        toneStyle.container,
        className,
      )}
      {...rest}
    >
      <div className={cn("mt-0.5 shrink-0", toneStyle.icon)}>
        {icon ?? <Glyph className="h-4 w-4" aria-hidden />}
      </div>
      <div className="flex-1 min-w-0">
        {title && (
          <p className={cn("text-sm font-medium tracking-tight", toneStyle.title)}>
            {title}
          </p>
        )}
        {description && (
          <p className={cn("mt-0.5 text-sm leading-relaxed", toneStyle.body)}>
            {description}
          </p>
        )}
        {children}
      </div>
      {action && <div className="shrink-0">{action}</div>}
      {onDismiss && (
        <button
          type="button"
          onClick={onDismiss}
          aria-label="Ignorer"
          className={cn("shrink-0 rounded-md p-1 transition-colors hover:bg-canvas/60", toneStyle.icon)}
        >
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden>
            <line x1="18" y1="6" x2="6" y2="18" />
            <line x1="6" y1="6" x2="18" y2="18" />
          </svg>
        </button>
      )}
    </div>
  );
}