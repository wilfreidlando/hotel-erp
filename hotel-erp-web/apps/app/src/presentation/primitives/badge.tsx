"use client";

import * as React from "react";
import { cn } from "@hotel-erp/utils";

/**
 * Variant — open string union for forward compatibility.
 *
 * The renderer treats unknown variants as the default neutral style,
 * so consumers can pass any string (e.g. workflow statuses from the
 * backend) without breaking the build.
 */
export type Variant =
  | "neutral"
  | "success"
  | "warning"
  | "danger"
  | "info"
  | "gold"
  | "muted"
  | (string & {});

const VARIANTS: Record<string, string> = {
  neutral: "bg-ink-100 text-ink-700 ring-1 ring-inset ring-ink-200",
  success: "bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200",
  warning: "bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200",
  danger: "bg-ruby-50 text-ruby-700 ring-1 ring-inset ring-ruby-200",
  info: "bg-royal-50 text-royal-700 ring-1 ring-inset ring-royal-200",
  gold: "bg-gold-50 text-gold-700 ring-1 ring-inset ring-gold-200",
  muted: "bg-canvas-subtle text-ink-500 ring-1 ring-inset ring-ink-200",
};

export interface BadgeProps extends React.HTMLAttributes<HTMLSpanElement> {
  variant?: Variant;
  size?: "sm" | "md";
}

export function Badge({
  variant = "neutral",
  size = "sm",
  className,
  children,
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
        variant === "info" && "bg-royal-500",
        variant === "neutral" && "bg-ink-400",
        variant === "muted" && "bg-ink-300",
      )}
    />
  );
}
