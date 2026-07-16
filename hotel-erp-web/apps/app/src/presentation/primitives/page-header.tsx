import * as React from "react";
import { cn } from "@hotel-erp/utils";

/**
 * PageHeader — large display title + optional kicker + actions.
 *
 * Use at the top of every page:
 *   <PageHeader kicker="Module 2" title="Chambres" actions={...}>
 *     Description optionnelle sous le titre.
 *   </PageHeader>
 */
export interface PageHeaderProps {
  kicker?: string;
  title: string;
  description?: string;
  actions?: React.ReactNode;
  className?: string;
}

export function PageHeader({
  kicker,
  title,
  description,
  actions,
  className,
}: PageHeaderProps) {
  return (
    <header
      className={cn(
        "flex flex-col gap-4 border-b border-ink-100 pb-8 mb-8 sm:flex-row sm:items-end sm:justify-between",
        className,
      )}
    >
      <div>
        {kicker && (
          <p className="mb-2 text-micro uppercase tracking-[0.2em] text-gold-700">
            {kicker}
          </p>
        )}
        <h1 className="font-display text-display-md text-ink-900">{title}</h1>
        {description && (
          <p className="mt-3 max-w-2xl text-sm text-ink-500 leading-relaxed">
            {description}
          </p>
        )}
      </div>
      {actions && <div className="flex items-center gap-2">{actions}</div>}
    </header>
  );
}
