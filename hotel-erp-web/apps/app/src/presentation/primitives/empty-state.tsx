import * as React from "react";
import { cn } from "@hotel-erp/utils";
import { Inbox } from "lucide-react";

/**
 * Empty state — used when a list has no items or a search returns nothing.
 */
export interface EmptyStateProps {
  icon?: React.ReactNode;
  title: string;
  description?: string;
  action?: React.ReactNode;
  className?: string;
}

export function EmptyState({
  icon,
  title,
  description,
  action,
  className,
}: EmptyStateProps) {
  return (
    <div
      className={cn(
        "flex flex-col items-center justify-center gap-4 rounded-lg border border-dashed border-ink-200 bg-canvas-subtle/40 px-6 py-16 text-center",
        className,
      )}
    >
      <div className="rounded-full bg-canvas p-3 ring-1 ring-ink-200 text-ink-400">
        {icon ?? <Inbox className="h-6 w-6" />}
      </div>
      <div>
        <h3 className="font-display text-2xl text-ink-900">{title}</h3>
        {description && (
          <p className="mt-2 max-w-md text-sm text-ink-500 leading-relaxed">
            {description}
          </p>
        )}
      </div>
      {action}
    </div>
  );
}
