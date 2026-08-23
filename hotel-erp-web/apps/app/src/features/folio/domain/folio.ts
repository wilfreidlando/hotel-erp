/**
 * Folio state machine — mirror of backend {@see \App\Domain\Folio\Enums\FolioStatus}.
 *
 * Used to enable/disable UI actions on a folio (post charge, record payment,
 * close) based on the current folio status.
 *
 * Chantier 22 (M9-É14) — corrigé : `SUSPENDED` retiré. Ce statut
 * n'existe pas côté backend (`App\Domain\Folio\Enums\FolioStatus` ne
 * connaît que OPEN, CLOSED, CANCELLED — voir `packages/domain-types/src/folio.ts`,
 * déjà exact). La dérive avait été identifiée et corrigée dans
 * `@/presentation/status/status-labels` (commentaire explicite) mais
 * jamais reportée ici, alors que c'est CE fichier qui pilote
 * l'affichage des boutons d'action folio
 * (`reservation-folio-page.tsx`). Aucune donnée réelle ne portera
 * jamais ce statut : le retirer ne change rien en usage normal.
 */

export const FOLIO_STATUSES = ["OPEN", "CLOSED", "CANCELLED"] as const;

export type FolioStatus = (typeof FOLIO_STATUSES)[number];

export const FOLIO_STATUS_LABEL: Record<FolioStatus, string> = {
  OPEN: "Ouvert",
  CLOSED: "Soldé",
  CANCELLED: "Annulé",
};

export const FOLIO_STATUS_VARIANT: Record<
  FolioStatus,
  "default" | "info" | "success" | "warning" | "danger"
> = {
  OPEN: "info",
  CLOSED: "success",
  CANCELLED: "danger",
};

export type FolioAction = "postCharge" | "recordPayment" | "close" | "reopen";

const TRANSITIONS: Record<FolioStatus, FolioAction[]> = {
  OPEN: ["postCharge", "recordPayment", "close"],
  CLOSED: ["reopen"],
  CANCELLED: [],
};

export function availableFolioActions(status: FolioStatus): FolioAction[] {
  return TRANSITIONS[status] ?? [];
}

export function canPerformFolioAction(
  status: FolioStatus,
  action: FolioAction,
): boolean {
  return availableFolioActions(status).includes(action);
}

/** Libellé métier d'une ligne de folio. */
export const FOLIO_LINE_KIND_LABEL: Record<string, string> = {
  ROOM: "Chambre",
  FOOD_BEVERAGE: "Restaurant / Bar",
  MINIBAR: "Minibar",
  SPA: "Spa",
  PARKING: "Parking",
  LAUNDRY: "Blanchisserie",
  WELLNESS: "Bien-être",
  CONFERENCE: "Salle de réunion",
  EXTRA_BED: "Lit supplémentaire",
  PET: "Animal",
  CITY_TAX: "Taxe de séjour",
  VAT: "TVA",
  TOURISM_TAX: "Taxe de tourisme",
  GESTURE_COMMERCIAL: "Gestes commerciaux",
  PAYMENT: "Paiement",
  REFUND: "Remboursement",
  DEPOSIT: "Acompte",
  ADJUSTMENT: "Ajustement",
  TRANSFER: "Transfert",
};