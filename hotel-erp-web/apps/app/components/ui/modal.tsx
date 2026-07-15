"use client";

import { cn } from "@/lib/utils";
import * as React from "react";
import { X } from "lucide-react";
import { Button } from "./button";

export interface ModalProps {
  open: boolean;
  onClose: () => void;
  title: string;
  description?: string;
  children: React.ReactNode;
  footer?: React.ReactNode;
  size?: "sm" | "md" | "lg" | "xl";
  /** When true, clicking the backdrop does NOT close the modal. */
  dismissable?: boolean;
  initialFocusRef?: React.RefObject<HTMLElement>;
}

const SIZE_CLASSES: Record<NonNullable<ModalProps["size"]>, string> = {
  sm: "max-w-sm",
  md: "max-w-md",
  lg: "max-w-2xl",
  xl: "max-w-4xl",
};

/**
 * Modal — accessible dialog built on the native `<dialog>` element.
 *
 * - traps focus while open (the browser does this for native dialogs)
 * - closes on Escape unless `dismissable={false}`
 * - closes on backdrop click unless `dismissable={false}`
 * - exposes `aria-labelledby` / `aria-describedby` via title / description
 */
export function Modal({
  open,
  onClose,
  title,
  description,
  children,
  footer,
  size = "md",
  dismissable = true,
  initialFocusRef,
}: ModalProps) {
  const dialogRef = React.useRef<HTMLDialogElement>(null);

  React.useEffect(() => {
    const dialog = dialogRef.current;
    if (!dialog) return;

    if (open && !dialog.open) {
      dialog.showModal();
      // After the dialog opens, move focus to the initial target.
      requestAnimationFrame(() => {
        if (initialFocusRef?.current) {
          initialFocusRef.current.focus();
        } else {
          const first = dialog.querySelector<HTMLElement>(
            "input, select, textarea, button, [tabindex]:not([tabindex='-1'])",
          );
          first?.focus();
        }
      });
    } else if (!open && dialog.open) {
      dialog.close();
    }
  }, [open, initialFocusRef]);

  // Listen for the native `cancel` event (Escape key) and `close`.
  React.useEffect(() => {
    const dialog = dialogRef.current;
    if (!dialog) return;

    const handleClose = () => onClose();
    const handleCancel = (e: Event) => {
      if (!dismissable) {
        e.preventDefault();
      } else {
        onClose();
      }
    };
    dialog.addEventListener("close", handleClose);
    dialog.addEventListener("cancel", handleCancel);
    return () => {
      dialog.removeEventListener("close", handleClose);
      dialog.removeEventListener("cancel", handleCancel);
    };
  }, [dismissable, onClose]);

  // Backdrop click — close on click outside the inner content.
  const handleBackdropClick = (e: React.MouseEvent<HTMLDialogElement>) => {
    if (!dismissable) return;
    if (e.target === dialogRef.current) {
      onClose();
    }
  };

  const titleId = React.useId();
  const descId = React.useId();

  return (
    <dialog
      ref={dialogRef}
      onClick={handleBackdropClick}
      aria-labelledby={titleId}
      aria-describedby={description ? descId : undefined}
      className={cn(
        "w-full rounded-lg border border-gray-200 bg-white p-0 shadow-2xl backdrop:bg-black/50",
        "dark:border-gray-800 dark:bg-gray-900",
        SIZE_CLASSES[size],
      )}
    >
      <div className="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
        <div className="min-w-0 flex-1">
          <h2 id={titleId} className="text-base font-semibold text-gray-900 dark:text-gray-100">
            {title}
          </h2>
          {description && (
            <p id={descId} className="mt-1 text-sm text-gray-500 dark:text-gray-400">
              {description}
            </p>
          )}
        </div>
        <Button
          type="button"
          variant="ghost"
          size="icon"
          onClick={onClose}
          aria-label="Close dialog"
          className="-mr-2 -mt-1"
        >
          <X className="h-4 w-4" />
        </Button>
      </div>
      <div className="max-h-[70vh] overflow-y-auto px-5 py-4">{children}</div>
      {footer && (
        <div className="flex items-center justify-end gap-2 border-t border-gray-100 px-5 py-3 dark:border-gray-800">
          {footer}
        </div>
      )}
    </dialog>
  );
}
