"use client";

import * as React from "react";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import type { UUID } from "@hotel-erp/domain-types";

export interface BrandCharter {
  logo_url: string | null;
  primary_color: string | null;
  secondary_color: string | null;
  display_name: string;
  country_code: string;
  currency: string;
  star_rating: number | null;
  contact: {
    city: string | null;
    address: string | null;
    phone: string | null;
    email: string | null;
  };
}

interface BrandContextValue {
  charter: BrandCharter | null;
  isLoading: boolean;
  error: Error | null;
  refresh: () => void;
}

const BrandContext = React.createContext<BrandContextValue | null>(null);

export interface BrandProviderProps {
  children: React.ReactNode;
  initialCharter?: BrandCharter | null;
}

const FALLBACK: BrandCharter = {
  logo_url: null,
  primary_color: null,
  secondary_color: null,
  display_name: "MYHOTEL237",
  country_code: "FR",
  currency: "XAF",
  star_rating: null,
  contact: { city: null, address: null, phone: null, email: null },
};

/**
 * Brand charter loader.
 *
 * The charter (logo, colors) lives on the `Brand` model — each
 * establishment inherits from its `brand_id`. We therefore:
 *   1. Fetch the establishment → get `brand_id` + identity fields.
 *   2. If `brand_id`, fetch the Brand → get the charter.
 *
 * If anything is missing, we fall back to a neutral MYHOTEL237 charter
 * so every page can render without crashing.
 */
export function BrandProvider({ children, initialCharter = null }: BrandProviderProps) {
  const { session } = useSessionContext();
  const establishmentId = (session?.establishmentId ?? "") as UUID | "";
  const [refreshKey, setRefreshKey] = React.useState(0);

  const { data, isLoading, error } = useQuery<BrandCharter | null>({
    queryKey: ["brand-charter", establishmentId, refreshKey],
    queryFn: async (): Promise<BrandCharter | null> => {
      if (!session || !establishmentId) return null;
      const client = createApiClient({ session });
      // The /establishments/{id} endpoint lives in the GROUP scope
      // (admin only). Operators in the establishment scope don't
      // have it. The brand charter is only meaningful for the
      // platform view, so a 404 is silently ignored here — the
      // dashboard falls back to the default charter baked into the
      // shell.
      type EstForCharter = {
        name: string;
        country_code: string;
        currency: string;
        address: unknown;
        star_rating: number | null;
        brand_id: string | null;
      };
      let est: EstForCharter | null = null;
      try {
        const estRes = await client.establishments.getEstablishment(establishmentId);
        const data = estRes.data as unknown as EstForCharter | null;
        if (!data) return null;
        est = data;
      } catch {
        return null;
      }

      let charter: { logo_url?: string | null; primary_color?: string | null; secondary_color?: string | null } | null = null;
      if (est.brand_id) {
        try {
          const brandRes = await client.establishments.getBrand(est.brand_id);
          charter = brandRes.data.charter ?? null;
        } catch {
          charter = null;
        }
      }

      return {
        logo_url: charter?.logo_url ?? null,
        primary_color: charter?.primary_color ?? null,
        secondary_color: charter?.secondary_color ?? null,
        display_name: est.name,
        country_code: est.country_code,
        currency: est.currency,
        star_rating: est.star_rating ?? null,
        contact: {
          city:
            typeof est.address === "object" && est.address !== null
              ? (est.address as { city?: string }).city ?? null
              : null,
          address:
            typeof est.address === "object" && est.address !== null
              ? (est.address as { street?: string }).street ?? null
              : null,
          phone: null,
          email: null,
        },
      };
    },
    enabled: !!session && !!establishmentId,
    staleTime: 5 * 60 * 1000,
  });

  const value: BrandContextValue = {
    charter: data ?? initialCharter,
    isLoading,
    error: error as Error | null,
    refresh: () => setRefreshKey((k) => k + 1),
  };

  React.useEffect(() => {
    const root = document.documentElement;
    if (value.charter?.primary_color) {
      root.style.setProperty("--brand-primary", value.charter.primary_color);
    }
    if (value.charter?.secondary_color) {
      root.style.setProperty("--brand-secondary", value.charter.secondary_color);
    }
  }, [value.charter?.primary_color, value.charter?.secondary_color]);

  return <BrandContext.Provider value={value}>{children}</BrandContext.Provider>;
}

export function useBrand(): BrandContextValue {
  const ctx = React.useContext(BrandContext);
  if (ctx === null) {
    throw new Error("useBrand must be used within a BrandProvider");
  }
  return ctx;
}

export { FALLBACK as BRAND_FALLBACK };
