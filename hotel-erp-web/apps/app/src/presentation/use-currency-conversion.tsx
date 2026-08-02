"use client";

/**
 * useCurrencyConversion — Sprint F6-T3.
 *
 * Fetches the live FX rates for the active establishment (via
 * `client.configuration.listCurrencies()`) and exposes a `convert`
 * helper that uses the base currency as the reference.
 *
 * The hook caches via TanStack Query (key: `configuration-currencies`
 * scoped by establishment_id) so multiple components share the same
 * rates without re-hitting the API.
 *
 * Usage:
 *   const fx = useCurrencyConversion();
 *   fx.convert(100, "USD");           // → number in base currency
 *   fx.format(100, "USD");            // → "100,00 $US ≈ 92,00 €"
 */

import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import { useEstablishmentStore } from "@hotel-erp/state";
import {
  convertCurrency,
  formatConvertedCurrency,
  formatCurrency,
  type FxRates,
} from "./formatters";

export function useCurrencyConversion() {
  const { session } = useSessionContext();
  const establishmentId = useEstablishmentStore((s) => s.activeEstablishmentId);

  const query = useQuery({
    queryKey: ["configuration-currencies", establishmentId],
    queryFn: async () => {
      if (!session) return null;
      const client = createApiClient({ session });
      const res = await client.configuration.listCurrencies({
        establishment_id: establishmentId ?? undefined,
      });
      const list = (res.data ?? []) as Array<{
        code: string;
        is_base: boolean;
        exchange_rate_to_base: string | null;
      }>;
      const base = list.find((c) => c.is_base);
      if (!base) {
        return { base: "EUR", rates: {} } as FxRates;
      }
      const rates: Record<string, number> = {};
      for (const c of list) {
        if (c.code !== base.code && c.exchange_rate_to_base) {
          const r = parseFloat(c.exchange_rate_to_base);
          if (Number.isFinite(r) && r > 0) rates[c.code] = r;
        }
      }
      return { base: base.code, rates } as FxRates;
    },
    enabled: !!session,
    staleTime: 5 * 60 * 1000, // 5 min — FX rates are stable
  });

  const fx: FxRates = query.data ?? { base: "EUR", rates: {} };

  return {
    base: fx.base,
    rates: fx.rates,
    isLoading: query.isLoading,
    convert: (amount: number, from: string) => convertCurrency(amount, from, fx),
    format: (amount: number, from: string) => formatConvertedCurrency(amount, from, fx),
    formatBase: (amount: number) => formatCurrency(amount, fx.base),
  };
}