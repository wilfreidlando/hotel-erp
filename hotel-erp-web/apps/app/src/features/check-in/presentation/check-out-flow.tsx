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
 *   - nightlyRate        (for F2-T4 late fee preview)
 *
 * Sprint F2-T2 + F2-T4.
 */

import * as React from "react";
import { CheckOutSheet } from "@/features/check-in/presentation/check-out-sheet";
import { useFolioList } from "@/features/folio/hooks";

interface Props {
  reservationId: string;
  nightlyRate?: string;
  onClose: () => void;
  onSuccess?: (reservationId: string) => void;
}

export function CheckOutFlow({
  reservationId,
  nightlyRate,
  onClose,
  onSuccess,
}: Props) {
  const foliosQuery = useFolioList({ reservation_id: reservationId });
  const folio = foliosQuery.data?.data?.find((f) => f.status === "OPEN") ?? foliosQuery.data?.data?.[0];
  const balance = folio ? (folio.balance_cents / 100).toFixed(2) : undefined;

  return (
    <CheckOutSheet
      reservationId={reservationId}
      folioId={folio?.id}
      outstandingBalance={balance}
      currency={folio?.currency ?? "EUR"}
      nightlyRate={nightlyRate}
      onClose={onClose}
      onSuccess={onSuccess}
    />
  );
}