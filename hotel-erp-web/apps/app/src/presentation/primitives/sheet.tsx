"use client";

import * as React from "react";
import { cn } from "@hotel-erp/utils";
import { X } from "lucide-react";

/**
 * Sheet — sliding side panel (used for filters, details, drawers).
 *
 * Slides in from the right by default. Backdrop is dimmed ivory,
 * content uses elevated shadow. Closes on Escape or backdrop click.
 */
export interface SheetProps {
  open: boolean;
  onClose: () => void;
  side?: "right" | "left";
  title?: string;
  description?: string;
  className?: string;
  children: React.ReactNode;
}

export function Sheet({
  open,
  onClose,
  side = "right",
  title,
  description,
  className,
  children,
}: SheetProps) {
  React.useEffect(() => {
    if (!open) return;
    const onKey = (e: KeyboardEvent): void => {
      if (e.key === "Escape") onClose();
    };
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  }, [open, onClose]);

  if (!open) return null;

  return (
    <div className="fixed inset-0 z-50 flex">
      <div
        className="fixed inset-0 bg-ink-950/40 backdrop-blur-sm animate-fade-in"
        onClick={onClose}
        aria-hidden
      />
      <aside
        role="dialog"
        aria-modal="true"
        aria-label={title}
        className={cn(
          "relative ml-auto flex h-full w-full max-w-md flex-col bg-canvas shadow-overlay",
          side === "right"
            ? "animate-slide-up"
            : "mr-auto",
          className,
        )}
      >
        {(title || description) && (
          <header className="flex items-start justify-between border-b border-ink-100 px-6 py-5">
            <div>
              {title && (
                <h2 className="font-display text-2xl text-ink-900">{title}</h2>
              )}
              {description && (
                <p className="mt-1 text-sm text-ink-500">{description}</p>
              )}
            </div>
            <button
              type="button"
              onClick={onClose}
              aria-label="Fermer"
              className="rounded-md p-1.5 text-ink-400 transition-colors hover:bg-ink-100 hover:text-ink-900"
            >
              <X className="h-5 w-5" />
            </button>
          </header>
        )}
        <div className="flex-1 overflow-y-auto">{children}</div>
      </aside>
    </div>
  );
}
