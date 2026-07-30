"use client";

import * as React from "react";
import { cn } from "@hotel-erp/utils";
import { ChevronRight } from "lucide-react";

export interface CrumbItem {
  label: string;
  href?: string;
}

export interface BreadcrumbsProps {
  items: CrumbItem[];
  className?: string;
}

export function Breadcrumbs({ items, className }: BreadcrumbsProps) {
  return (
    <nav aria-label="Fil d'Ariane" className={cn("flex items-center gap-1 text-sm", className)}>
      {items.map((item, index) => {
        const last = index === items.length - 1;
        return (
          <React.Fragment key={`${item.label}-${index}`}>
            {item.href && !last ? (
              <a href={item.href} className="text-ink-500 transition-colors hover:text-ink-900">
                {item.label}
              </a>
            ) : (
              <span className={cn("truncate", last ? "font-medium text-ink-900" : "text-ink-500")}>
                {item.label}
              </span>
            )}
            {!last && <ChevronRight className="h-3.5 w-3.5 shrink-0 text-ink-300" aria-hidden />}
          </React.Fragment>
        );
      })}
    </nav>
  );
}
