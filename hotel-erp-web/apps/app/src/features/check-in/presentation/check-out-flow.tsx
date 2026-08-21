"use client";

/**
 * Wraps CheckOutSheet with the folio-loading logic so the parent
 * (reservation-list-page) only has to pass the reservation id.
 *
 * Reads the latest OPEN folio for the reservation via useFolioList,
 * then forwards:
 *   - folioId            (to useRecordFolioPayment)
 *   - outstandingBalance (for the CheckOutSheet UI)
 *   - currency           (for display)
 *
 * Sprint F2-T2.
 */

import * as React from "react";
import { CheckOutSheet } from "@/features/check-in/presentation/check-out-sheet";
import { useFolioList } from "@/features/folio/hooks";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";

interface Props {
  reservationId: string;
  onClose: () => void;
  onSuccess?: (reservationId: string) => void;
}

export function CheckOutFlow({
  reservationId,
  onClose,
  onSuccess,
}: Props) {
  const foliosQuery = useFolioList({ reservation_id: reservationId });
  const folio = foliosQuery.data?.data?.find((f) => f.status === "OPEN") ?? foliosQuery.data?.data?.[0];
  // Chantier 22 (M9-É14) — corrigé : `.toFixed(2)` figeait deux
  // décimales pour toute devise, contraire à la règle « les décimales
  // sont une propriété de la devise » (franc CFA n'en a aucune).
  // `outstandingBalance` n'est qu'un repli textuel — `CheckOutSheet`
  // recalcule déjà le solde en centimes depuis sa propre requête
  // folio dès qu'elle répond — donc aucun arrondi métier n'a besoin
  // d'être appliqué ici, juste une représentation numérique fidèle.
  const balance = folio ? String(folio.balance_cents / 100) : undefined;
  // Repli sur "EUR" en dur retiré (D-027) — même mécanisme que
  // `billing-page.tsx` : devise de base de l'établissement.
  const fx = useCurrencyConversion();

  return (
    <CheckOutSheet
      reservationId={reservationId}
      folioId={folio?.id}
      outstandingBalance={balance}
      currency={folio?.currency ?? fx.base}
      onClose={onClose}
      onSuccess={onSuccess}
    />
  );
}