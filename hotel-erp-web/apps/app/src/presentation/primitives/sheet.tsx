"use client";

import * as React from "react";
import { cn } from "@hotel-erp/utils";
import { X } from "lucide-react";

/**
 * Sheet — sliding side panel (used for filters, details, drawers).
 *
 * Slides in from the right by default. Backdrop is dimmed ivory,
 * content uses elevated shadow. Closes on Escape or backdrop click.
 *
 * Sub-components:
 *   - SheetContent    : scrollable body wrapper
 *   - SheetHeader     : top section with title + close button
 *   - SheetTitle      : h2 title inside SheetHeader
 *   - SheetDescription : paragraph below the title
 *   - SheetFooter     : sticky bottom action bar
 *
 * The simple `title` / `description` props are kept for back-compat
 * with consumers that don't need the full header layout.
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
          "relative flex h-full w-full max-w-md flex-col bg-canvas shadow-overlay",
          side === "right"
            ? "ml-auto animate-slide-in-right"
            : "mr-auto animate-slide-in-left",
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

/* -------------------------------------------------------------------------- */
/* Sub-components — composable layout for the Sheet body.                     */
/* -------------------------------------------------------------------------- */

export function SheetContent({
  className,
  children,
}: {
  className?: string;
  children: React.ReactNode;
}) {
  return (
    <div className={cn("flex h-full flex-col", className)}>{children}</div>
  );
}

export function SheetHeader({
  className,
  children,
}: {
  className?: string;
  children: React.ReactNode;
}) {
  return (
    <div
      className={cn(
        "flex items-start justify-between border-b border-ink-100 px-6 py-5",
        className,
      )}
    >
      <div className="min-w-0 flex-1">{children}</div>
      {/* Consumers are expected to render the close button themselves
          (e.g. <SheetClose />) — kept out of the layout to allow custom
          action rows. */}
    </div>
  );
}

export function SheetTitle({
  className,
  children,
}: {
  className?: string;
  children: React.ReactNode;
}) {
  return (
    <h2 className={cn("font-display text-2xl text-ink-900", className)}>
      {children}
    </h2>
  );
}

export function SheetDescription({
  className,
  children,
}: {
  className?: string;
  children: React.ReactNode;
}) {
  return (
    <p className={cn("mt-1 text-sm text-ink-500", className)}>{children}</p>
  );
}

export function SheetFooter({
  className,
  children,
}: {
  className?: string;
  children: React.ReactNode;
}) {
  return (
    <div
      className={cn(
        "sticky bottom-0 flex items-center justify-end gap-2 border-t border-ink-100 bg-canvas px-6 py-4",
        className,
      )}
    >
      {children}
    </div>
  );
}

/* -------------------------------------------------------------------------- */
/* Modal — centered dialog (vs Sheet which is a side panel).                  */
/* -------------------------------------------------------------------------- */

export interface ModalProps {
  open?: boolean;
  title?: string;
  description?: string;
  onClose: () => void;
  className?: string;
  size?: "sm" | "md" | "lg" | "xl";
  children: React.ReactNode;
}

const MODAL_SIZES: Record<NonNullable<ModalProps["size"]>, string> = {
  sm: "max-w-sm",
  md: "max-w-md",
  lg: "max-w-lg",
  xl: "max-w-xl",
};

/**
 * Modal — centered overlay dialog.
 *
 * Backdrop dims the page and closes the modal on click. Escape also
 * closes. The body is a centered card with rounded top corners and
 * a close button (X) in the top-right.
 *
 * `open` defaults to `true` for ergonomic inline usage (most callers
 * only mount this component when they want it visible).
 */
export function Modal({
  open = true,
  title,
  description,
  onClose,
  className,
  size = "md",
  children,
}: ModalProps) {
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
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div
        className="fixed inset-0 bg-ink-950/50 backdrop-blur-sm animate-fade-in"
        onClick={onClose}
        aria-hidden
      />
      <div
        role="dialog"
        aria-modal="true"
        aria-label={title}
        className={cn(
          "relative z-10 flex max-h-[85vh] w-full flex-col rounded-card bg-canvas shadow-overlay animate-fade-in",
          MODAL_SIZES[size],
          className,
        )}
      >
        {title && (
          <header className="flex items-start justify-between border-b border-ink-100 px-6 py-4">
            <div>
              <h2 className="font-display text-xl text-ink-900">{title}</h2>
              {description && <p className="mt-1 text-sm text-ink-500">{description}</p>}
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
      </div>
    </div>
  );
}

/* -------------------------------------------------------------------------- */
/* Sub-components — composable layout for a Modal body (mirrors Sheet's, so   */
/* callers that used the sliding Sheet as a de-facto modal switch by simply   */
/* renaming Sheet* → Modal* and dropping `side`).                             */
/* -------------------------------------------------------------------------- */

export function ModalBody({
  className,
  children,
}: {
  className?: string;
  children: React.ReactNode;
}) {
  return <div className={cn("flex-1 overflow-y-auto", className)}>{children}</div>;
}

export function ModalHeader({
  className,
  children,
}: {
  className?: string;
  children: React.ReactNode;
}) {
  return (
    <div
      className={cn(
        "flex items-start justify-between border-b border-ink-100 px-6 py-5",
        className,
      )}
    >
      <div className="min-w-0 flex-1">{children}</div>
    </div>
  );
}

export function ModalTitle({
  className,
  children,
}: {
  className?: string;
  children: React.ReactNode;
}) {
  return (
    <h2 className={cn("font-display text-xl text-ink-900", className)}>{children}</h2>
  );
}

export function ModalDescription({
  className,
  children,
}: {
  className?: string;
  children: React.ReactNode;
}) {
  return <p className={cn("mt-1 text-sm text-ink-500", className)}>{children}</p>;
}

export function ModalFooter({
  className,
  children,
}: {
  className?: string;
  children: React.ReactNode;
}) {
  return (
    <div
      className={cn(
        "sticky bottom-0 flex items-center justify-end gap-2 border-t border-ink-100 bg-canvas px-6 py-4",
        className,
      )}
    >
      {children}
    </div>
  );
}
