"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { groupEstablishmentsKeys } from "@/features/group-establishments/use-group-establishments";
import type { DirectorAssignment } from "@hotel-erp/domain-types";

/**
 * Désignation d'un directeur d'établissement — GR-4bis (21 août 2026).
 *
 * `POST /group/establishments/{id}/designate-director`
 * (`GroupDirectorController::designate`) existait déjà côté backend,
 * protégé par `group.establishment.designate_director`, mais aucun
 * écran ne le consommait. Idempotent côté serveur : redésigner la
 * même personne réactive le rattachement s'il avait été révoqué.
 *
 * ⚠️ **Pas de mutation symétrique de révocation** — aucune route
 * `.../revoke-director` n'existe côté portail groupe (vérifié :
 * `GroupDirectorController` n'a qu'une méthode `designate`,
 * `RevokeRoleAction` n'est exposée que par le portail établissement).
 * GR-4bis prévoit pourtant « désignation et révocation » — écart
 * consigné dans `docs/01-metier/niveau-groupe/README.md` §11, pas
 * comblé ici (aucune route inventée sans ADR).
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
      // Le listing des établissements n'affiche pas le directeur —
      // rien à invalider côté données affichées, mais on garde
      // l'invalidation pour la fraîcheur générale (compteurs, etc.).
      qc.invalidateQueries({ queryKey: groupEstablishmentsKeys.list() });
      toast.success(`${vars.email} a été désigné(e) directeur/directrice.`);
    },
    onError: (err) => {
      toast.error(friendlyApiMessage(err));
    },
  });
}
