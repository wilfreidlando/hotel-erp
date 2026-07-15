"use client";

import { cn } from "@/lib/utils";
import { AlertCircle, Inbox, type LucideIcon } from "lucide-react";

export interface EmptyStateProps {
  title: string;
  description?: string;
  icon?: LucideIcon;
  action?: React.ReactNode;
  className?: string;
  variant?: "empty" | "error";
}

/**
 * Generic empty / error state placeholder. Pass an `action` (e.g. a
 * Button) to give the user a recovery path.
 */
export function EmptyState({
  title,
  description,
  icon,
  action,
  className,
  variant = "empty",
}: EmptyStateProps) {
  const Icon = icon ?? (variant === "error" ? AlertCircle : Inbox);
  return (
    <div
      className={cn(
        "flex flex-col items-center justify-center rounded-lg border border-dashed px-6 py-12 text-center",
        variant === "error" ? "border-red-200 bg-red-50/50" : "border-gray-200 bg-gray-50/50",
        className,
      )}
    >
      <Icon
        className={cn(
          "h-10 w-10",
          variant === "error" ? "text-red-400" : "text-gray-400",
        )}
        aria-hidden
      />
      <h3 className="mt-3 text-sm font-semibold text-gray-900">{title}</h3>
      {description && <p className="mt-1 max-w-sm text-sm text-gray-500">{description}</p>}
      {action && <div className="mt-4">{action}</div>}
    </div>
  );
}
