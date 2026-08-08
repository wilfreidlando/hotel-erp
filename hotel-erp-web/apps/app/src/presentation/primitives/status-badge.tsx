"use client";

import * as React from "react";
import { Badge, Dot } from "./badge";
import { cn } from "@hotel-erp/utils";
import type { Variant } from "./types";

/**
 * StatusVariant — closed list of statuses the StatusBadge styles.
 * Kept narrow on purpose (no `(string & {})` widening) so consumers
 * always pass a real design-system tone.
 */
export type StatusVariant =
  | "success" | "warning" | "danger" | "info" | "neutral" | "muted" | "gold";

export interface StatusBadgeProps {
  label: string;
  variant?: StatusVariant | Variant;
  dot?: boolean;
  className?: string;
}

/**
 * StatusBadge — small friendly pill that translates a backend status
 * into a user-readable label with a consistent color.
 */
export function StatusBadge({ label, variant = "neutral", dot = false, className }: StatusBadgeProps) {
  return (
    <Badge variant={variant} className={cn("font-medium", className)}>
      {dot && <Dot variant={variant} />}
      {label}
    </Badge>
  );
}
