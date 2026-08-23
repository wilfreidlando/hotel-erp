"use client";

import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import type { DirectorListItem } from "@hotel-erp/domain-types";

/**
 * Listing hook — directeurs actuellement en poste dans le groupe.
 *
 * Chantier 7 (23 août 2026, GR-É14bis) — `GET /group/directors`
 * n'existait pas ; l'écran affichait « Non renseigné » pour tout
 * établissement faute d'un moyen de savoir sans un appel par
 * établissement (N+1, décision du 21 août 2026 de ne rien ajouter
 * dans ces conditions). Une seule requête, jointe côté serveur,
 * résout le problème sans réintroduire le N+1 refusé.
 */
export const groupDirectorsKeys = {
  all: ["group-directors"] as const,
  list: () => [...groupDirectorsKeys.all, "list"] as const,
};

export function useGroupDirectors() {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  return useQuery<DirectorListItem[], ApiError>({
    queryKey: groupDirectorsKeys.list(),
    queryFn: async () => {
      const client = createApiClient({ session });
      client.setGroup(groupId);
      const res = await client.group.listDirectors();
      return res.data;
    },
    enabled: !!session && !!groupId,
    staleTime: 30_000,
  });
}
