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
  subtitle?: string;
  description?: string;
  /**
   * Breadcrumb trail. Back-compat alias for the old `description`
   * prop in some pages: an array of `{ label, href? }` is rendered as
   * a small trail above the title.
   */
  breadcrumbs?: Array<{ label: string; href?: string }>;
  actions?: React.ReactNode;
  className?: string;
}

export function PageHeader({
  kicker,
  title,
  subtitle,
  description,
  breadcrumbs,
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
        {breadcrumbs && breadcrumbs.length > 0 && (
          <nav
            aria-label="Fil d'Ariane"
            className="mb-2 flex flex-wrap items-center gap-1 text-micro text-ink-500"
          >
            {breadcrumbs.map((c, i) => (
              <span key={`${c.label}-${i}`} className="flex items-center gap-1">
                {i > 0 && <span className="text-ink-300">/</span>}
                {c.href ? (
                  <a href={c.href} className="hover:text-ink-900 hover:underline">
                    {c.label}
                  </a>
                ) : (
                  <span>{c.label}</span>
                )}
              </span>
            ))}
          </nav>
        )}
        <h1 className="font-display text-display-md text-ink-900">{title}</h1>
        {subtitle && (
          <p className="mt-2 text-sm text-ink-500">{subtitle}</p>
        )}
        {description && !subtitle && (
          <p className="mt-3 max-w-2xl text-sm text-ink-500 leading-relaxed">
            {description}
          </p>
        )}
      </div>
      {actions && <div className="flex items-center gap-2">{actions}</div>}
    </header>
  );
}
