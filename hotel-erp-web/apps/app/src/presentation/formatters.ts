/**
 * Shared formatters for the UI layer.
 *
 * Pure functions only — no DOM, no React. Used by every page to
 * render currency, dates, statuses, and quantities in a human-
 * friendly way. We never expose raw technical fields (UUIDs,
 * timestamps, server statuses).
 */

const CURRENCY_FORMATTERS = new Map<string, Intl.NumberFormat>();

/**
 * Formate un montant dans sa devise. Le nombre de décimales est une
 * propriété de la devise, jamais une constante (règle du dépôt) : on
 * laisse `Intl.NumberFormat` dériver le nombre de décimales propre à
 * chaque devise ISO 4217 (0 pour XAF — pas de sous-unité — 2 pour
 * EUR/USD…) plutôt que de le figer nous-mêmes.
 */
export function formatCurrency(amount: string | number | null | undefined, currency = "XAF"): string {
  if (amount === null || amount === undefined || amount === "") return "—";
  const num = typeof amount === "string" ? Number(amount) : amount;
  if (!Number.isFinite(num)) return "—";
  const key = currency;
  let fmt = CURRENCY_FORMATTERS.get(key);
  if (!fmt) {
    fmt = new Intl.NumberFormat("fr-FR", {
      style: "currency",
      currency,
      currencyDisplay: "symbol",
    });
    CURRENCY_FORMATTERS.set(key, fmt);
  }
  return fmt.format(num);
}

// =====================================================================
// Sprint F6-T3 — Currency conversion (FX).
// =====================================================================
//
// The backend stores `exchange_rate_to_base` on each Currency (Module 6,
// DCD Vol.2). When the UI receives an amount in a non-base currency,
// it can convert to the base via `convertCurrency()`.
//
// `rates` is a simple map: { "USD": 1.085, "GBP": 0.85, ... } where
// 1 unit of `from` currency = `rates[from]` units of `base` currency.
// Example: convertCurrency(100, "USD", "EUR", { USD: 0.92 })
//        = 100 * 0.92 = 92 EUR
//
// The `useCurrencyConversion` React hook (defined below) fetches the
// live rates via `client.configuration.listCurrencies({ is_base: true })`
// and caches them in a TanStack Query so multiple components share
// the same FX data.
// =====================================================================

export interface FxRates {
  /** Map of currency code → rate against the base currency. */
  rates: Record<string, number>;
  /** ISO code of the base currency. */
  base: string;
}

/**
 * Pure conversion function. Given an amount in `from` currency,
 * returns the equivalent in `base` currency using `rates[from]`.
 * If the rate is unknown, returns the original amount.
 */
export function convertCurrency(
  amount: number,
  from: string,
  fx: FxRates,
): number {
  if (from === fx.base) return amount;
  const rate = fx.rates[from];
  if (rate === undefined || !Number.isFinite(rate)) return amount;
  return amount * rate;
}

/**
 * Format a converted amount: "100 USD ≈ 92,00 €" (when base is EUR).
 */
export function formatConvertedCurrency(
  amount: number,
  from: string,
  fx: FxRates,
): string {
  if (from === fx.base) return formatCurrency(amount, from);
  const converted = convertCurrency(amount, from, fx);
  return `${formatCurrency(amount, from)} ≈ ${formatCurrency(converted, fx.base)}`;
}

const CURRENCY_DECIMALS = new Map<string, number>();

/**
 * Nombre de décimales propre à une devise (0 pour XAF, 2 pour
 * EUR/USD…), dérivé d'`Intl.NumberFormat` — jamais une constante
 * figée (règle du dépôt, cf. `formatCurrency` ci-dessus). Sert à
 * calibrer les champs de saisie de montant (`step` d'un `<input
 * type="number">`) sans supposer deux décimales pour toute devise.
 */
export function getCurrencyDecimals(currency = "XAF"): number {
  const cached = CURRENCY_DECIMALS.get(currency);
  if (cached !== undefined) return cached;
  const decimals = resolveCurrencyDecimals(currency);
  CURRENCY_DECIMALS.set(currency, decimals);
  return decimals;
}

function resolveCurrencyDecimals(currency: string): number {
  try {
    return (
      new Intl.NumberFormat("fr-FR", {
        style: "currency",
        currency,
      }).resolvedOptions().maximumFractionDigits ?? 0
    );
  } catch {
    return 0;
  }
}

/** `step` HTML pour un `<input type="number">` de saisie de montant. */
export function getCurrencyStep(currency = "XAF"): string {
  const decimals = getCurrencyDecimals(currency);
  return decimals === 0 ? "1" : (1 / 10 ** decimals).toString();
}

export function formatQuantity(amount: string | number | null | undefined, unit?: string): string {
  if (amount === null || amount === undefined || amount === "") return "—";
  const num = typeof amount === "string" ? Number(amount) : amount;
  if (!Number.isFinite(num)) return "—";
  const formatted = num.toLocaleString("fr-FR", {
    minimumFractionDigits: 0,
    maximumFractionDigits: 3,
  });
  return unit ? `${formatted} ${unit}` : formatted;
}

export function formatPercent(value: string | number | null | undefined): string {
  if (value === null || value === undefined || value === "") return "—";
  const num = typeof value === "string" ? Number(value) : value;
  if (!Number.isFinite(num)) return "—";
  return `${num.toLocaleString("fr-FR", { maximumFractionDigits: 1 })} %`;
}

export function formatDate(iso: string | null | undefined): string {
  if (!iso) return "—";
  try {
    return new Date(iso).toLocaleDateString("fr-FR", {
      day: "2-digit",
      month: "2-digit",
      year: "numeric",
    });
  } catch {
    return "—";
  }
}

export function formatDateTime(iso: string | null | undefined): string {
  if (!iso) return "—";
  try {
    return new Date(iso).toLocaleString("fr-FR", {
      day: "2-digit",
      month: "2-digit",
      year: "numeric",
      hour: "2-digit",
      minute: "2-digit",
    });
  } catch {
    return "—";
  }
}

export function formatDuration(seconds: number | null | undefined): string {
  if (seconds === null || seconds === undefined) return "—";
  const s = Math.floor(seconds);
  const h = Math.floor(s / 3600);
  const m = Math.floor((s % 3600) / 60);
  if (h > 0) return `${h} h ${m} min`;
  return `${m} min`;
}

export function formatRelative(iso: string | null | undefined): string {
  if (!iso) return "—";
  const date = new Date(iso);
  const now = Date.now();
  const diff = (date.getTime() - now) / 1000;
  const abs = Math.abs(diff);
  const formatter = new Intl.RelativeTimeFormat("fr-FR", { numeric: "auto" });
  if (abs < 60) return formatter.format(Math.round(diff), "second");
  if (abs < 3600) return formatter.format(Math.round(diff / 60), "minute");
  if (abs < 86400) return formatter.format(Math.round(diff / 3600), "hour");
  if (abs < 2592000) return formatter.format(Math.round(diff / 86400), "day");
  return formatter.format(Math.round(diff / 2592000), "month");
}

// ============================================================
// Status translation tables
// ============================================================

export const STOCK_MOVEMENT_LABELS: Record<string, string> = {
  PURCHASE_RECEIPT: "Réception fournisseur",
  SALE_CONSUMPTION: "Vente",
  MINIBAR_CONSUMPTION: "Minibar",
  MAINTENANCE_CONSUMPTION: "Maintenance",
  ROOM_SERVICE_CONSUMPTION: "Room service",
  TRANSFER_OUT: "Transfert sortant",
  TRANSFER_IN: "Transfert entrant",
  INVENTORY_ADJUSTMENT: "Ajustement inventaire",
  WASTAGE: "Perte / casse",
  RETURN_TO_SUPPLIER: "Retour fournisseur",
  OPENING_BALANCE: "Stock initial",
};

export const PURCHASE_REQUEST_STATUS_LABELS: Record<string, string> = {
  DRAFT: "Brouillon",
  PENDING_APPROVAL: "En attente de validation",
  APPROVED: "Validée",
  REJECTED: "Refusée",
  CONVERTED: "Transformée en bon de commande",
  CANCELLED: "Annulée",
};

export const PURCHASE_ORDER_STATUS_LABELS: Record<string, string> = {
  DRAFT: "Brouillon",
  PENDING_APPROVAL: "En attente de validation",
  APPROVED: "Validé",
  SENT: "Envoyé au fournisseur",
  PARTIALLY_RECEIVED: "Partiellement reçu",
  FULLY_RECEIVED: "Totalement reçu",
  INVOICED: "Facturé",
  CLOSED: "Clôturé",
  CANCELLED: "Annulé",
};

export const GOODS_RECEIPT_STATUS_LABELS: Record<string, string> = {
  DRAFT: "Brouillon",
  RECEIVED: "Réceptionné",
  VALIDATED: "Validé",
  CANCELLED: "Annulé",
};

export const SUPPLIER_INVOICE_STATUS_LABELS: Record<string, string> = {
  PENDING_MATCH: "En attente de rapprochement",
  THREE_WAY_MATCHED: "Rapproché (3-way OK)",
  TWO_WAY_MATCHED: "Rapproché (2-way)",
  DISPUTED: "Litige",
  APPROVED: "Validée",
  PAID: "Payée",
  CANCELLED: "Annulée",
};

export const INVENTORY_COUNT_STATUS_LABELS: Record<string, string> = {
  DRAFT: "Brouillon",
  IN_PROGRESS: "En cours",
  AWAITING_VALIDATION: "À valider",
  VALIDATED: "Validé",
  CANCELLED: "Annulé",
};

export const POS_SALE_STATUS_LABELS: Record<string, string> = {
  open: "En cours",
  transferred_to_folio: "Reportée sur la chambre",
  cancelled: "Annulée",
  paid: "Encaissée",
};

export const POS_LINE_STATUS_LABELS: Record<string, string> = {
  draft: "Saisie",
  sent_to_kitchen: "En cuisine",
  in_preparation: "En préparation",
  ready: "Prêt à servir",
  served: "Servi",
  voided: "Annulé",
};

export const WAREHOUSE_KIND_LABELS: Record<string, string> = {
  KITCHEN: "Cuisine",
  BAR: "Bar",
  PASTRY: "Pâtisserie",
  ECONOMAT: "Économat",
  TECHNIQUE: "Stock technique",
  MINIBAR_STOCK: "Stock minibar",
  OTHER: "Autre",
};

export const STOCK_ITEM_KIND_LABELS: Record<string, string> = {
  FOOD: "Alimentation",
  BEVERAGE: "Boisson",
  CONSUMABLE: "Consommable",
  SPARE_PART: "Pièce détachée",
  LINEN: "Linge",
  OTHER: "Autre",
};

export const UNIT_LABELS: Record<string, string> = {
  KG: "kg",
  G: "g",
  L: "L",
  CL: "cl",
  UNIT: "unité",
  BOTTLE: "bouteille",
  CASE: "carton",
  HOUR: "heure",
  OTHER: "—",
};

// ============================================================
// Status → variant (color) helpers
// ============================================================

export function purchaseRequestStatusVariant(status: string): "success" | "warning" | "danger" | "info" | "neutral" | "muted" {
  switch (status) {
    case "APPROVED": return "success";
    case "PENDING_APPROVAL": return "warning";
    case "REJECTED": return "danger";
    case "CONVERTED": return "info";
    case "CANCELLED": return "muted";
    default: return "neutral";
  }
}

export function purchaseOrderStatusVariant(status: string): "success" | "warning" | "danger" | "info" | "neutral" | "muted" {
  switch (status) {
    case "APPROVED": case "FULLY_RECEIVED": return "success";
    case "SENT": case "INVOICED": return "info";
    case "PARTIALLY_RECEIVED": return "warning";
    case "CANCELLED": return "muted";
    default: return "neutral";
  }
}

export function supplierInvoiceStatusVariant(status: string): "success" | "warning" | "danger" | "info" | "neutral" | "muted" {
  switch (status) {
    case "APPROVED": case "PAID": return "success";
    case "THREE_WAY_MATCHED": case "TWO_WAY_MATCHED": return "info";
    case "PENDING_MATCH": return "warning";
    case "DISPUTED": return "danger";
    case "CANCELLED": return "muted";
    default: return "neutral";
  }
}

export function inventoryCountStatusVariant(status: string): "success" | "warning" | "danger" | "info" | "neutral" | "muted" {
  switch (status) {
    case "VALIDATED": return "success";
    case "IN_PROGRESS": return "info";
    case "AWAITING_VALIDATION": return "warning";
    case "CANCELLED": return "muted";
    default: return "neutral";
  }
}

export function posSaleStatusVariant(status: string): "success" | "warning" | "danger" | "info" | "neutral" {
  switch (status) {
    case "paid": return "success";
    case "transferred_to_folio": return "info";
    case "cancelled": return "danger";
    case "open": return "warning";
    default: return "neutral";
  }
}

export function posLineStatusVariant(status: string): "success" | "warning" | "danger" | "info" | "neutral" {
  switch (status) {
    case "served": return "success";
    case "ready": return "info";
    case "in_preparation": return "warning";
    case "voided": return "danger";
    default: return "neutral";
  }
}
