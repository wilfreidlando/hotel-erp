"use client";

import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import type { GroupDashboard } from "@hotel-erp/domain-types";

/**
 * Group-level dashboard hook — portail siège client.
 *
 * Utilisé par `/group/dashboard` (cf. surface `(group)` — ADR-0031).
 *
 * ⚠️ **Aucun identifiant de groupe n'est passé en paramètre.**
 * Le périmètre est résolu côté serveur par `EnsureGroupContext`
 * à partir de l'en-tête `X-Group-Id` (émis par `HttpClient.setGroup()`
 * depuis `Session.groupId`) ou du rattachement utilisateur-groupe.
 *
 * Si la session est hydratée mais sans `groupId`, la requête est
 * désactivée et l'écran portail traitera l'état *« aucun groupe
 * rattaché »* via le rendu explicite (cf. `group.dashboard.empty.noGroup`).
 *
 * Le `queryKey` reste stable pour permettre l'invalidation future
 * par un canal de notifications groupe (cf. chantier 7 Vague B).
 */
export const groupDashboardKeys = {
  all: ["group-dashboard"] as const,
  detail: () => [...groupDashboardKeys.all, "detail"] as const,
};

export function useGroupDashboard() {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  return useQuery<GroupDashboard, ApiError>({
    queryKey: groupDashboardKeys.detail(),
    queryFn: async () => {
      const client = createApiClient({ session });
      // Garantit l'émission de `X-Group-Id` même si la factory n'a pas
      // été initialisée avec un `groupId` explicite (parité avec
      // `setEstablishment`).
      client.setGroup(groupId);
      const res = await client.group.dashboard();
      return res.data;
    },
    enabled: !!session && !!groupId,
    // KPIs sensibles au temps mais le portail groupe n'a pas de
    // mode hors-ligne (cf. niveau-groupe §9) — 60 s suffit.
    refetchInterval: 60_000,
    // Pas de mise en cache stale sur retour arrière : on est sur
    // une vue de consolidation, pas un écran transactionnel.
    staleTime: 0,
  });
}