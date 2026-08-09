"use client";

import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import type { GroupEstablishment } from "@hotel-erp/domain-types";

/**
 * Listing hook — établissements rattachés au groupe courant.
 *
 * Surface `(group)` (ADR-0031). Conso `GET /api/v1/group/establishments`
 * via `GroupClient.listEstablishments()`.
 *
 * ⚠️ **Aucun identifiant de groupe n'est passé en paramètre.** Le
 * périmètre est résolu côté serveur par `EnsureGroupContext` à partir
 * de l'en-tête `X-Group-Id` (émis par `HttpClient.setGroup()`) ou du
 * rattachement utilisateur-groupe.
 *
 * Si la session n'a pas de `groupId`, la requête est désactivée et
 * l'écran traitera l'état "droit refusé" / "aucun groupe rattaché"
 * via le rendu explicite (cf. `group.establishments.noGroup`).
 *
 * Le `queryKey` reste stable pour permettre l'invalidation future
 * par un canal de notifications groupe (cf. chantier 7 Vague B) ou
 * par les mutations `use-mutations.ts` (`create / update / delete`).
 */
export const groupEstablishmentsKeys = {
  all: ["group-establishments"] as const,
  list: () => [...groupEstablishmentsKeys.all, "list"] as const,
  detail: (id: string) => [...groupEstablishmentsKeys.all, "detail", id] as const,
};

export function useGroupEstablishments() {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  return useQuery<GroupEstablishment[], ApiError>({
    queryKey: groupEstablishmentsKeys.list(),
    queryFn: async () => {
      const client = createApiClient({ session });
      client.setGroup(groupId);
      const res = await client.group.listEstablishments();
      return res.data;
    },
    enabled: !!session && !!groupId,
    // Le portail groupe exige une connexion (cf. interfaces.md — pas
    // de mode hors-ligne sur le portail groupe). Une fenêtre de 60 s
    // suffit pour rester raisonnable face aux modifications côté
    // back-office sans recharger agressivement.
    refetchInterval: 60_000,
    // Données faiblement volatiles côté portail (créations rares) —
    // 30 s de cache évitent les allers-retours sur navigation arrière.
    staleTime: 30_000,
  });
}