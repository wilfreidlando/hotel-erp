"use client";

import { CashSessionPage } from "@/features/pos/presentation/cash-session-page";

/**
 * /cash/movements — Mouvements de caisse (sidebar entry).
 *
 * Same workspace as /cash — the movements panel is on the right side
 * of the CashSessionPage. Kept as a dedicated route for bookmark /
 * direct-link convenience (the operator can pin "movements" in the
 * browser).
 */
export default function CashMovementsPage() {
  return <CashSessionPage />;
}
