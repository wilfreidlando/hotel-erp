"use client";

import { CashSessionPage } from "@/features/pos/presentation/cash-session-page";

/**
 * /cash — Sessions de caisse (sidebar entry).
 *
 * Re-export of the existing POS CashSessionPage workspace. The
 * workspace carries the full feature set (open/close/count/movements/
 * round-change) — see `features/pos/presentation/cash-session-page.tsx`.
 *
 * This route exists to repair the sidebar links (F7 audit: "Sidebar
 * /cash et /cash/movements cassées — routes inexistantes").
 */
export default function CashPage() {
  return <CashSessionPage />;
}
