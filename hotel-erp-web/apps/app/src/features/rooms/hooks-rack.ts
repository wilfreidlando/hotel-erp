"use client";

/**
 * M2-18 — Hooks React Query pour la vue "Room Rack" (plan des
 * chambres color-codé) et la cartographie (plan d'étage cliquable).
 *
 * Le Room Rack est l'écran que le gérant consulte en début de shift
 * et la réceptionniste garde ouvert toute la journée. C'est la
 * représentation la plus dense du système — toutes les chambres,
 * leur statut, le client en place (s'il y a), le code couleur.
 *
 * Polling 5s en attendant l'arrivée de Reverb côté M2-22 (cf.
 * chantier 16 Vague 1 — la chaîne de notification M2 est en place ;
 * reste à câbler le front sur le `ReverbProvider`).
 */

import { createApiClient } from "@hotel-erp/auth";
import type { UUID } from "@hotel-erp/domain-types";
import { queryKeys } from "@hotel-erp/query";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useEffect } from "react";

import { useSessionContext } from "@/application/session/session-provider";

const POLL_INTERVAL_MS = 5_000;

interface UseRoomRackArgs {
  establishmentId: UUID | null | undefined;
  building?: string;
  /** Si défini, filtre la cartographie par étage. */
  floor?: number;
}

export function useRoomRack({ establishmentId, building }: UseRoomRackArgs) {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: queryKeys.rooms.rack({
      establishment_id: establishmentId ?? "",
      building,
    }),
    queryFn: async () => {
      if (!establishmentId) return null;
      const client = createApiClient({ session });
      return client.rooms.rack({ establishment_id: establishmentId, building });
    },
    enabled: !!session && !!establishmentId,
    refetchInterval: POLL_INTERVAL_MS,
    staleTime: POLL_INTERVAL_MS / 2,
  });
}

export function useCleaningBoard({ establishmentId, building }: UseRoomRackArgs) {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: [queryKeys.rooms.all, "cleaning-board", establishmentId ?? "", building ?? ""],
    queryFn: async () => {
      if (!establishmentId) return null;
      const client = createApiClient({ session });
      return client.rooms.cleaningBoard({ establishment_id: establishmentId, building });
    },
    enabled: !!session && !!establishmentId,
    refetchInterval: POLL_INTERVAL_MS,
    staleTime: POLL_INTERVAL_MS / 2,
  });
}

export function useCartography({ establishmentId, floor }: UseRoomRackArgs) {
  const { session } = useSessionContext();
  return useQuery({
    queryKey: [...queryKeys.rooms.all, "cartography", establishmentId ?? "", floor ?? ""],
    queryFn: async () => {
      if (!establishmentId) return null;
      const client = createApiClient({ session });
      return client.rooms.cartography({ establishment_id: establishmentId, floor });
    },
    enabled: !!session && !!establishmentId,
    refetchInterval: POLL_INTERVAL_MS,
    staleTime: POLL_INTERVAL_MS / 2,
  });
}

/**
 * Surclassement (M3-9). Mutation : change la catégorie d'une chambre.
 * Le prix convenu de la réservation existante n'est PAS modifié
 * (M3-11) — c'est l'établissement qui décide au cas par cas, jamais
 * automatique.
 */
export function useChangeRoomCategory() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (args: { room_id: UUID; new_category_id: UUID; reason?: string }) => {
      const client = createApiClient({ session });
      const res = await client.rooms.changeRoomCategory(args);
      return res.data;
    },
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
    },
  });
}

/**
 * Surclasse automatiquement les requêtes de rooms (utilisé par
 * `useChangeRoomStatus`, `useBlockRoom` etc.). Le hook
 * `useEffect` invalide aussi les queries de rack/cleaning/cartography
 * pour rafraîchir l'UI.
 */
export function useInvalidateRoomViews() {
  const qc = useQueryClient();
  return () => qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
}

/**
 * Hook utilitaire : déclenche un re-fetch périodique des vues de
 * chambre. Utilisé sur la page Room Rack pour garantir la
 * "réflexion sans délai perceptible" (M2-22) tant que Reverb n'est
 * pas branché sur le front.
 */
export function useRoomViewsPolling(enabled: boolean) {
  const qc = useQueryClient();
  useEffect(() => {
    if (!enabled) return;
    const interval = setInterval(() => {
      void qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
    }, POLL_INTERVAL_MS);
    return () => clearInterval(interval);
  }, [enabled, qc]);
}