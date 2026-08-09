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
 * ## Câblage backend défectueux — audit du 9 août 2026, C-1
 *
 * L'endpoint `GET /api/v1/group/subscription` est aujourd'hui câblé sur
 * `SubscriptionController::show`, qui lit `X-Establishment-Id` pour
 * résoudre l'abonnement. Le portail groupe n'émet pas ce header par
 * construction (il émet `X-Group-Id`, ADR-0031). Tant que le backend
 * n'est pas corrigé, **l'appel ne renvoie pas une souscription valide**.
 *
 * Conséquence côté UI : la requête est volontairement **désactivée
 * par défaut** (`enabled: false`). L'écran portail affiche alors un
 * état vide motivé par un libellé métier — pas un écran vide, pas un
 * spinner infini, pas un message d'erreur système. Ce choix préserve
 * la promesse de l'interface : ne jamais afficher une donnée qu'on
 * ne sait pas lire.
 *
 * Pour basculer l'écran en mode « consultation effective », passer
 * `enabled: true` une fois le backend corrigé (audit C-1 remédié).
 * Les erreurs 404/500 resteront mappées vers l'état vide motivé par
 * l'écran, conformément au contrat à six états.
 *
 * Le `queryKey` reste stable pour permettre l'invalidation future
 * par un canal de notifications groupe (cf. chantier 7 Vague B).
 */
export const groupSubscriptionKeys = {
  all: ["group-subscription"] as const,
  detail: () => [...groupSubscriptionKeys.all, "detail"] as const,
};

export interface UseGroupSubscriptionOptions {
  /**
   * Active ou non l'appel réseau. **Par défaut `false`** : tant que le
   * câblage backend n'est pas corrigé (audit C-1), on n'émet pas
   * l'appel — l'écran affiche son état vide motivé.
   */
  enabled?: boolean;
}

export function useGroupSubscription(options: UseGroupSubscriptionOptions = {}) {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  const networkEnabled = options.enabled ?? false;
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
    // Double condition : session + rattachement groupe + activation
    // explicite par le consommateur. Tant que la troisième condition
    // n'est pas satisfaite, la requête ne part pas et l'écran affiche
    // son état vide motivé par l'audit C-1.
    enabled: !!session && !!groupId && networkEnabled,
    // Pas de tentative automatique tant que le câblage est cassé.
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