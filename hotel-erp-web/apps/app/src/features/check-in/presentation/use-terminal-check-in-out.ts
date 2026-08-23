"use client";

/**
 * Check-in / check-out — surface Terminal (offline-first).
 *
 * Chantier 5 (23 août 2026) — défaut 3 de l'audit du 20 août 2026 :
 * `use-check-in-out.ts` (réutilisé jusqu'ici par l'écran réception du
 * Terminal, via ses tuiles d'action qui renvoyaient vers l'écran
 * back-office `/reservations`) appelle `createApiClient` en HTTP
 * direct — correct pour le back-office (en ligne strictement), mais
 * la navigation vers cet écran depuis la réception faisait sortir
 * l'utilisateur de la surface Terminal (interfaces.md : « aucune
 * surface ne dépend d'une autre », « un écran appartient à une seule
 * surface »), perdant au passage l'indicateur de synchronisation et
 * toute capacité hors-ligne : réseau coupé, le geste échouait
 * purement et simplement.
 *
 * Ce hook est le pendant Terminal, dédié : passe par
 * `useReservationsRepository()` (ADR-0014 §3.5), qui résout vers
 * `PowerSyncReservationsRepository` sous `RepositoryProvider
 * mode="terminal"` — écriture locale immédiate (retour sans attendre
 * le réseau) puis mise en file dans `pending_mutations`, remontée par
 * `HttpBackend.uploadData()` (`offline-provider.tsx`) à la
 * reconnexion. Même patron déjà en place pour le folio
 * (`features/folio/hooks.ts`).
 *
 * Ne remplace pas `use-check-in-out.ts` (back-office, HTTP direct,
 * correct pour cette surface) — même précédent que `useOpenFolio`
 * dans `folio/hooks.ts`, qui documente pourquoi certains chemins
 * restent HTTP-only par choix, pas par oubli.
 */
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { queryKeys } from "@hotel-erp/query";
import type { Reservation, UUID } from "@hotel-erp/domain-types";
import { useReservationsRepository } from "@/application/providers/repository-provider";

export function useTerminalCheckIn() {
  const repo = useReservationsRepository();
  const qc = useQueryClient();
  const toast = useToast();

  return useMutation<
    Reservation,
    Error,
    { id: UUID; room_id: UUID; expected_check_out_time?: string }
  >({
    mutationFn: (args) => repo.checkIn(args),
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      qc.setQueryData(queryKeys.reservations.detail(data.id), data);
      toast.success(`Check-in enregistré — ${data.reference}.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err, "le check-in")),
  });
}

export function useTerminalCheckOut() {
  const repo = useReservationsRepository();
  const qc = useQueryClient();
  const toast = useToast();

  return useMutation<Reservation, Error, { id: UUID; notes?: string }>({
    mutationFn: (args) => repo.checkOut(args),
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      qc.invalidateQueries({ queryKey: queryKeys.folios.all });
      qc.setQueryData(queryKeys.reservations.detail(data.id), data);
      toast.success(`Check-out enregistré — ${data.reference}.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err, "le check-out")),
  });
}
