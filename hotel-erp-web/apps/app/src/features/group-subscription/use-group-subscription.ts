"use client";

import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import type { GroupSubscription } from "@hotel-erp/domain-types";

/**
 * Group-level subscription hook — portail siège client.
 *
 * Utilisé par `/group/subscription` (cf. surface `(group)` — ADR-0031).
 *
 * ⚠️ **Aucun identifiant de groupe n'est passé en paramètre.**
 * Le périmètre est résolu côté serveur par `EnsureGroupContext`
 * à partir de l'en-tête `X-Group-Id` (émis par `HttpClient.setGroup()`
 * depuis `Session.groupId`).
 *
 * ## C-1 (9 août) corrigé le 11 août — SA-É1
 *
 * L'endpoint `GET /api/v1/group/subscription` était câblé sur
 * `SubscriptionController::show`, qui ne lisait que `X-Establishment-Id`
 * — header que le portail groupe n'émet pas. SA-É1 (D-007, SA-2) a
 * rattaché la souscription au groupe et le contrôleur résout
 * désormais `X-Group-Id` en priorité. La requête est **activée par
 * défaut**.
 *
 * Le `queryKey` reste stable pour permettre l'invalidation future
 * par un canal de notifications groupe (cf. chantier 7 Vague B).
 */
export const groupSubscriptionKeys = {
  all: ["group-subscription"] as const,
  detail: () => [...groupSubscriptionKeys.all, "detail"] as const,
};

export interface UseGroupSubscriptionOptions {
  /** Désactive l'appel réseau (ex. pendant un test d'un autre état d'écran). Actif par défaut. */
  enabled?: boolean;
}

export function useGroupSubscription(options: UseGroupSubscriptionOptions = {}) {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  const networkEnabled = options.enabled ?? true;
  return useQuery<GroupSubscription, ApiError>({
    queryKey: groupSubscriptionKeys.detail(),
    queryFn: async () => {
      const client = createApiClient({ session });
      // Garantit l'émission de `X-Group-Id` même si la factory n'a pas
      // été initialisée avec un `groupId` explicite (parité avec
      // `useGroupDashboard`).
      client.setGroup(groupId);
      const res = await client.group.getSubscription();
      return res.data;
    },
    enabled: !!session && !!groupId && networkEnabled,
    retry: (failureCount, err) => {
      // 404 = endpoint présent mais aucune souscription consolidée.
      // On ne retry pas — l'écran traitera l'état via la clause `error`.
      if (err instanceof ApiError && (err.status === 404 || err.status === 403)) {
        return false;
      }
      return failureCount < 1;
    },
    // Pas de cache stale : la souscription change d'état par action
    // humaine (validation, paiement) — l'écran demandera à
    // l'utilisateur de rafraîchir explicitement.
    staleTime: 0,
  });
}