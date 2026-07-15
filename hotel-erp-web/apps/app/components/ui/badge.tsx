"use client";

import { cn } from "@/lib/utils";

export type BadgeVariant =
  | "neutral"
  | "success"
  | "warning"
  | "danger"
  | "info"
  | "draft"
  | "active"
  | "paused"
  | "archived";

const VARIANT_CLASSES: Record<BadgeVariant, string> = {
  neutral: "bg-gray-100 text-gray-800 ring-gray-600/20",
  success: "bg-green-100 text-green-800 ring-green-600/20",
  warning: "bg-yellow-100 text-yellow-800 ring-yellow-600/20",
  danger: "bg-red-100 text-red-800 ring-red-600/20",
  info: "bg-blue-100 text-blue-800 ring-blue-600/20",
  draft: "bg-gray-100 text-gray-700 ring-gray-500/20",
  active: "bg-green-100 text-green-800 ring-green-600/20",
  paused: "bg-yellow-100 text-yellow-800 ring-yellow-600/20",
  archived: "bg-gray-100 text-gray-500 ring-gray-400/20",
};

export interface BadgeProps {
  variant?: BadgeVariant;
  className?: string;
  children: React.ReactNode;
}

export function Badge({ variant = "neutral", className, children }: BadgeProps) {
  return (
    <span
      className={cn(
        "inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset",
        VARIANT_CLASSES[variant],
        className,
      )}
    >
      {children}
    </span>
  );
}
