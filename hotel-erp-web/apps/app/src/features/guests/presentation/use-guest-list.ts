"use client";

import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import type { GuestDTO, CreateGuestPayload } from "@hotel-erp/api-client/modules/guests";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { queryKeys } from "@hotel-erp/query";
import type { PaginatedResult } from "@hotel-erp/domain-types";

/**
 * Liste des clients (M24) — back-office établissement. Requête
 * serveur classique, comme `useRoomList` : seul le terminal a besoin
 * du repli hors-ligne (M24 fiche §comportement hors-ligne — la
 * reconnaissance client au check-in, pas ce tableau de gestion).
 */
export function useGuestList(params?: {
  search?: string;
  blacklisted?: boolean;
  vip?: boolean;
  page?: number;
  per_page?: number;
}) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<GuestDTO>>({
    queryKey: queryKeys.guests.list(params as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.guests.list(params);
    },
    enabled: !!session,
  });
}

export function useCreateGuest() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<GuestDTO, ApiError, CreateGuestPayload>({
    mutationFn: async (payload) => {
      const client = createApiClient({ session });
      const res = await client.guests.create(payload);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.guests.all });
      toast.success("Client créé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err, "la création du client")),
  });
}
