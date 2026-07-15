"use client";

import * as React from "react";
import { X } from "lucide-react";
import { cn } from "@/lib/utils";

/**
 * Sheet — a side-drawer panel. Built for two use cases:
 *   1. Mobile navigation / secondary content (off-canvas)
 *   2. Right-side detail / quick-action panels on desktop
 *
 * The component is a *controlled* component: the caller owns the
 * `open` state. Close behavior (backdrop click + Escape) is wired
 * by default but can be disabled per-instance via `dismissable={false}`.
 *
 * Focus management:
 *   - On open, focus moves to the first focusable element inside the
 *     sheet (or the sheet itself if no focusable child).
 *   - On close, focus returns to the element that was focused when
 *     the sheet opened.
 *   - Tab / Shift+Tab cycles inside the sheet (focus trap).
 *
 * Body scroll is locked while the sheet is open.
 */
export interface SheetProps {
  open: boolean;
  onClose: () => void;
  children: React.ReactNode;
  /** Which edge the sheet anchors to. */
  side?: "right" | "left" | "top" | "bottom";
  /** Optional title used for the visual header + aria-labelledby. */
  title?: React.ReactNode;
  /** Optional description used for aria-describedby. */
  description?: React.ReactNode;
  /** When true (default), clicking the backdrop or pressing Escape closes the sheet. */
  dismissable?: boolean;
  /** When true, the close button is hidden. */
  hideCloseButton?: boolean;
  /** Max width as a Tailwind class. Defaults to `max-w-md`. */
  sizeClass?: string;
  className?: string;
}

const SIDE_CLASSES: Record<NonNullable<SheetProps["side"]>, string> = {
  right: "inset-y-0 right-0 border-l",
  left: "inset-y-0 left-0 border-r",
  top: "inset-x-0 top-0 border-b",
  bottom: "inset-x-0 bottom-0 border-t",
};

const SIDE_SIZE_DEFAULT: Record<NonNullable<SheetProps["side"]>, string> = {
  right: "h-full w-full max-w-md",
  left: "h-full w-full max-w-md",
  top: "w-full max-h-[80vh]",
  bottom: "w-full max-h-[80vh]",
};

export function Sheet({
  open,
  onClose,
  children,
  side = "right",
  title,
  description,
  dismissable = true,
  hideCloseButton = false,
  sizeClass,
  className,
}: SheetProps) {
  const sheetRef = React.useRef<HTMLDivElement | null>(null);
  const previouslyFocusedRef = React.useRef<HTMLElement | null>(null);
  const titleId = React.useId();

  // Lock body scroll + manage focus on open.
  React.useEffect(() => {
    if (!open) return;
    previouslyFocusedRef.current = document.activeElement as HTMLElement | null;
    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";

    // Move focus inside the sheet on the next tick (after paint).
    const id = window.setTimeout(() => {
      const focusable = sheetRef.current?.querySelector<HTMLElement>(
        'a, button, input, select, textarea, [tabindex]:not([tabindex="-1"])',
      );
      (focusable ?? sheetRef.current)?.focus();
    }, 0);

    return () => {
      window.clearTimeout(id);
      document.body.style.overflow = previousOverflow;
      previouslyFocusedRef.current?.focus?.();
    };
  }, [open]);

  // Escape + focus trap.
  React.useEffect(() => {
    if (!open) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape" && dismissable) {
        e.preventDefault();
        onClose();
        return;
      }
      if (e.key === "Tab") {
        const root = sheetRef.current;
        if (!root) return;
        const focusable = Array.from(
          root.querySelectorAll<HTMLElement>(
            'a, button, input, select, textarea, [tabindex]:not([tabindex="-1"])',
          ),
        ).filter((el) => !el.hasAttribute("disabled"));
        if (focusable.length === 0) {
          e.preventDefault();
          return;
        }
        const first = focusable[0]!;
        const last = focusable[focusable.length - 1]!;
        const active = document.activeElement as HTMLElement | null;
        if (e.shiftKey && active === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && active === last) {
          e.preventDefault();
          first.focus();
        }
      }
    };
    document.addEventListener("keydown", onKey);
    return () => document.removeEventListener("keydown", onKey);
  }, [open, dismissable, onClose]);

  if (!open) return null;

  return (
    <div className="fixed inset-0 z-50">
      {/* Backdrop */}
      <div
        className="absolute inset-0 bg-black/40 backdrop-blur-sm transition-opacity"
        onClick={dismissable ? onClose : undefined}
        aria-hidden
      />
      {/* Panel */}
      <div
        ref={sheetRef}
        role="dialog"
        aria-modal="true"
        aria-labelledby={title ? titleId : undefined}
        aria-describedby={description ? `${titleId}-desc` : undefined}
        tabIndex={-1}
        className={cn(
          "absolute bg-[var(--color-surface)] shadow-elevated outline-none",
          "animate-[sheet-in_220ms_ease-out]",
          SIDE_CLASSES[side],
          sizeClass ?? SIDE_SIZE_DEFAULT[side],
          className,
        )}
        style={{ borderColor: "var(--color-border)" }}
      >
        {(title || !hideCloseButton) && (
          <header
            className="flex items-center justify-between gap-3 border-b px-5 py-4"
            style={{ borderColor: "var(--color-border)" }}
          >
            <div className="min-w-0">
              {title && (
                <h2 id={titleId} className="truncate text-base font-semibold" style={{ color: "var(--color-ink)" }}>
                  {title}
                </h2>
              )}
              {description && (
                <p id={`${titleId}-desc`} className="mt-0.5 truncate text-xs" style={{ color: "var(--color-ink-3)" }}>
                  {description}
                </p>
              )}
            </div>
            {!hideCloseButton && (
              <button
                type="button"
                onClick={onClose}
                aria-label="Close"
                className="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-md text-[var(--color-ink-2)] transition-colors hover:bg-[var(--color-surface-2)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-[var(--color-surface)]"
              >
                <X className="h-4 w-4" aria-hidden />
              </button>
            )}
          </header>
        )}
        <div className="overflow-y-auto p-5" style={{ maxHeight: "calc(100% - 64px)" }}>
          {children}
        </div>
      </div>
    </div>
  );
}
