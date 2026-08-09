"use client";

import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import type { GroupEstablishment } from "@hotel-erp/domain-types";

/**
 * Détail hook — un établissement du groupe courant.
 *
 * Conso `GET /api/v1/group/establishments/{id}` via
 * `GroupClient.getEstablishment(id)`. La résolution du périmètre
 * groupe reste serveur : on ne passe pas de `groupId` au client.
 *
 * La requête est désactivée tant que `id` est vide ou que la
 * session n'a pas de rattachement groupe actif (cf. A18 « pas de
 * vue fusionnée inter-périmètres »).
 */
export const groupEstablishmentKeys = {
  all: ["group-establishment"] as const,
  detail: (id: string) => [...groupEstablishmentKeys.all, "detail", id] as const,
};

export function useGroupEstablishment(id: string | undefined) {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  return useQuery<GroupEstablishment, ApiError>({
    queryKey: groupEstablishmentKeys.detail(id ?? ""),
    queryFn: async () => {
      if (!id) throw new ApiError(0, { message: "missing id" });
      const client = createApiClient({ session });
      client.setGroup(groupId);
      const res = await client.group.getEstablishment(id);
      return res.data;
    },
    enabled: !!session && !!groupId && !!id,
    // L'écran détail d'un établissement n'a pas besoin d'un refetch
    // agressif — la donnée change au rythme des actions admin.
    refetchInterval: 60_000,
    staleTime: 30_000,
  });
}