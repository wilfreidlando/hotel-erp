"use client";

import * as React from "react";
import { useTranslations } from "next-intl";
import { Button } from "./button";
import { Modal } from "./modal";

export interface ConfirmDialogProps {
  open: boolean;
  onClose: () => void;
  onConfirm: () => void | Promise<void>;
  title: string;
  description?: string;
  confirmLabel?: string;
  cancelLabel?: string;
  variant?: "danger" | "primary";
  loading?: boolean;
  children?: React.ReactNode;
}

/**
 * A small confirmation dialog. Use it for destructive actions
 * (delete, revoke, archive) where the cost of a misclick is high.
 *
 * If `children` is provided, it replaces the default `<p>` description
 * block (useful for confirmation flows that need an extra input).
 *
 * `confirmLabel` and `cancelLabel` default to the translated
 * `common.confirm` / `common.cancel` if not provided.
 */
export function ConfirmDialog({
  open,
  onClose,
  onConfirm,
  title,
  description,
  confirmLabel,
  cancelLabel,
  variant = "danger",
  loading,
  children,
}: ConfirmDialogProps) {
  const t = useTranslations("common");
  const resolvedConfirm = confirmLabel ?? t("confirm");
  const resolvedCancel = cancelLabel ?? t("cancel");

  const handleConfirm = async () => {
    await onConfirm();
  };
  return (
    <Modal
      open={open}
      onClose={onClose}
      title={title}
      description={description}
      size="sm"
      footer={
        <>
          <Button variant="outline" onClick={onClose} disabled={loading}>
            {resolvedCancel}
          </Button>
          <Button
            variant={variant}
            onClick={handleConfirm}
            isLoading={loading}
          >
            {resolvedConfirm}
          </Button>
        </>
      }
    >
      {children ?? <p className="text-sm text-gray-600">{description}</p>}
    </Modal>
  );
}
