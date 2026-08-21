"use client";

import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useQuery } from "@tanstack/react-query";
import type {
  ApiResponse,
  SubscriptionInvoice,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * Hook de lecture d'une facture SaaS côté plateforme.
 *
 * Le typage `SubscriptionInvoice` est défini côté `@hotel-erp/domain-types`
 * mais reste volontairement permissif — le Resource peut renvoyer des
 * champs supplémentaires que la page détail consomme sans les typer
 * explicitement (cf. `unknown` casts dans `page.tsx`).
 */
export function usePlatformInvoice(id: UUID | string | undefined) {
  const { session } = useSessionContext();
  return useQuery<ApiResponse<SubscriptionInvoice>, ApiError>({
    queryKey: ["platform", "billing", "invoice", id],
    queryFn: async () => {
      if (!id) {
        throw new Error("Invoice id required");
      }
      const client = createApiClient({ session });
      return client.platform.getInvoice(id);
    },
    enabled: !!session && !!id,
  });
}
