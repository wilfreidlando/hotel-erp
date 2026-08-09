"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { ConfirmDialog } from "@/presentation/primitives";
import { useT } from "@/i18n/i18n";
import { useDeleteGroupEstablishment } from "./use-mutations";
import type { GroupEstablishment } from "@hotel-erp/domain-types";

/**
 * Suppression confirmée — établissement retiré du groupe.
 *
 * La règle métier M1-16 (« la mise en pause et l'archivage conservent
 * intégralement les données ») et le contrat CRUD backend (le DELETE
 * est une suppression de rattachement, pas un effacement de données)
 * sont rappelés dans le libellé de confirmation.
 */
export interface DeleteEstablishmentDialogProps {
  establishment: GroupEstablishment | null;
  open: boolean;
  onClose: () => void;
  /** Called once the deletion succeeded — used by the listing to
   *  navigate back if needed. */
  onDeleted?: () => void;
}

export function DeleteEstablishmentDialog({
  establishment,
  open,
  onClose,
  onDeleted,
}: DeleteEstablishmentDialogProps) {
  const router = useRouter();
  const t = useT();
  const del = useDeleteGroupEstablishment();

  React.useEffect(() => {
    if (!del.isSuccess) return;
    onDeleted?.();
    onClose();
    router.refresh();
  }, [del.isSuccess, onDeleted, onClose, router]);

  if (!establishment) return null;

  return (
    <ConfirmDialog
      open={open}
      variant="destructive"
      title={t("group.establishments.form.deleteTitle")}
      description={t("group.establishments.form.deleteDescription")}
      confirmLabel={t("group.establishments.form.confirmDelete")}
      cancelLabel={t("group.establishments.form.cancel")}
      loading={del.isPending}
      onConfirm={() => {
        del.mutate({ id: establishment.id, name: establishment.name });
      }}
      onClose={onClose}
    />
  );
}