"use client";

import * as React from "react";
import { cn } from "@hotel-erp/utils";
import { Button } from "./button";
import { Modal } from "./sheet";

/**
 * ConfirmDialog — modal that asks the operator to confirm a sensitive
 * action (delete, cancel reservation, force check-out, etc.).
 *
 * Variants:
 *   - "default" — neutral confirmation (cancel, back, ...)
 *   - "destructive" — destructive action (delete, force, ...)
 *
 * Usage:
 *   <ConfirmDialog
 *     open={open}
 *     title="Annuler la réservation ?"
 *     description="Cette action est définitive."
 *     confirmLabel="Annuler la réservation"
 *     variant="destructive"
 *     onConfirm={async () => { ... }}
 *     onClose={() => setOpen(false)}
 *   />
 */
export type ConfirmVariant = "default" | "destructive";

export interface ConfirmDialogProps {
  open: boolean;
  title: string;
  description?: React.ReactNode;
  confirmLabel?: string;
  cancelLabel?: string;
  variant?: ConfirmVariant;
  /** Disable confirm while the parent async action is running. */
  loading?: boolean;
  onConfirm: () => void | Promise<void>;
  onClose: () => void;
}

export function ConfirmDialog({
  open,
  title,
  description,
  confirmLabel = "Confirmer",
  cancelLabel = "Annuler",
  variant = "default",
  loading = false,
  onConfirm,
  onClose,
}: ConfirmDialogProps) {
  const handleConfirm = async (): Promise<void> => {
    try {
      await onConfirm();
    } finally {
      // The parent owns `open`; we don't close here automatically
      // because the parent may want to surface a success toast or
      // chain another action before dismissing.
    }
  };

  return (
    <Modal open={open} title={title} onClose={onClose}>
      <div className="space-y-4 px-6 py-4">
        {description && (
          <p className="text-sm text-ink-700">{description}</p>
        )}
        <div className={cn("flex justify-end gap-2 pt-2")}>
          <Button
            type="button"
            variant="outline"
            onClick={onClose}
            disabled={loading}
          >
            {cancelLabel}
          </Button>
          <Button
            type="button"
            variant={variant === "destructive" ? "destructive" : "primary"}
            onClick={handleConfirm}
            disabled={loading}
            isLoading={loading}
          >
            {confirmLabel}
          </Button>
        </div>
      </div>
    </Modal>
  );
}