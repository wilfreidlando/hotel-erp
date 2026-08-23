"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { groupEstablishmentsKeys } from "@/features/group-establishments/use-group-establishments";
import { groupDirectorsKeys } from "./use-directors";
import type { DirectorAssignment } from "@hotel-erp/domain-types";

/**
 * Désignation d'un directeur d'établissement — GR-4bis (21 août 2026).
 *
 * `POST /group/establishments/{id}/designate-director`
 * (`GroupDirectorController::designate`) existait déjà côté backend,
 * protégé par `group.establishment.designate_director`, mais aucun
 * écran ne le consommait. Idempotent côté serveur : redésigner la
 * même personne réactive le rattachement s'il avait été révoqué.
 */
export function useDesignateDirector() {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    DirectorAssignment,
    ApiError,
    { establishmentId: string; email: string }
  >({
    mutationFn: async ({ establishmentId, email }) => {
      const client = createApiClient({ session });
      client.setGroup(groupId);
      const res = await client.group.designateDirector(establishmentId, { email });
      return res.data;
    },
    onSuccess: (_data, vars) => {
      qc.invalidateQueries({ queryKey: groupEstablishmentsKeys.list() });
      qc.invalidateQueries({ queryKey: groupDirectorsKeys.list() });
      toast.success(`${vars.email} a été désigné(e) directeur/directrice.`);
    },
    onError: (err) => {
      toast.error(friendlyApiMessage(err));
    },
  });
}

/**
 * Révocation d'un directeur d'établissement — Chantier 7 (23 août
 * 2026, GR-É14bis). Symétrique à `useDesignateDirector` : GR-4bis
 * prévoit « désignation et révocation », seule la désignation
 * existait jusqu'ici.
 */
export function useRevokeDirector() {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    DirectorAssignment,
    ApiError,
    { userRoleId: string; reason?: string; directorName: string }
  >({
    mutationFn: async ({ userRoleId, reason }) => {
      const client = createApiClient({ session });
      client.setGroup(groupId);
      const res = await client.group.revokeDirector(userRoleId, { reason });
      return res.data;
    },
    onSuccess: (_data, vars) => {
      qc.invalidateQueries({ queryKey: groupEstablishmentsKeys.list() });
      qc.invalidateQueries({ queryKey: groupDirectorsKeys.list() });
      toast.success(`${vars.directorName} a été révoqué(e) de la direction.`);
    },
    onError: (err) => {
      toast.error(friendlyApiMessage(err));
    },
  });
}
