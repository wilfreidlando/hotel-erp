"use client";

/**
 * Group members (rattachements utilisateur → groupe) — mutations.
 *
 * Deux opérations :
 *   - `useAttachGroupMember` — `POST /api/v1/group/members` (idempotent)
 *   - `useDetachGroupMember` — `DELETE /api/v1/group/members/{userId}`
 *
 * ⚠️ **Aucun identifiant de groupe n'est passé en paramètre.** Le
 * périmètre est résolu côté serveur par `EnsureGroupContext`.
 *
 * Réponses d'erreur attendues du backend :
 *   - 403 GROUP_CONTEXT_MISSING — pas de périmètre groupe (rare).
 *   - 404 USER_NOT_FOUND — l'email fourni n'existe pas.
 *   - 422 SELF_REVOKE_FORBIDDEN — tentative de se révoquer soi-même (G3).
 *   - 404 NOT_FOUND — rattachement inexistant.
 *
 * L'UI ne valide pas côté front : on laisse le backend répondre et on
 * affiche son message dans un toast d'erreur (cf. règle « pas de règle
 * métier dans l'écran »).
 */

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { groupMembersKeys } from "./use-group-members";
import type { AttachGroupMemberInput, GroupMember, UUID } from "@hotel-erp/domain-types";

export function useAttachGroupMember() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<GroupMember, ApiError, AttachGroupMemberInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.group.attachMember(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: groupMembersKeys.all });
      // Toast de succès traduit côté composant — ici on reste générique
      // parce que les libellés métier vivent dans le dictionnaire i18n.
      toast.success("Collaborateur rattaché.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDetachGroupMember() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<GroupMember, ApiError, { userId: UUID }>({
    mutationFn: async ({ userId }) => {
      const client = createApiClient({ session });
      const res = await client.group.detachMember(userId);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: groupMembersKeys.all });
      toast.success("Rattachement révoqué.");
    },
    onError: (err) => {
      // G3 (SELF_REVOKE_FORBIDDEN) — sécurité cosmétique uniquement :
      // le backend est l'autorité. On remonte le message tel quel.
      toast.error(friendlyApiMessage(err));
    },
  });
}