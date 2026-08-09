"use client";

/**
 * Group members (rattachements utilisateur → groupe) — list hook.
 *
 * Surface `(group)` (portail siège client) — cf. ADR-0031.
 * Module M4 (Administration & sécurité des accès).
 *
 * ⚠️ **Aucun identifiant de groupe n'est passé en paramètre.** Le
 * périmètre est résolu côté serveur par le middleware `EnsureGroupContext`
 * à partir de l'en-tête `X-Group-Id` (émis par `HttpClient.setGroup()`
 * depuis `Session.groupId`) ou du rattachement utilisateur-groupe.
 *
 * Invariants backend reflétés par l'UI (pas vérifiés ici — le backend
 * reste l'autorité) :
 *   - G3 — un utilisateur ne peut pas se révoquer lui-même ;
 *   - G4 — seul le responsable de groupe peut attribuer des rôles groupe.
 *
 * Cf. `GroupMemberController` (backend) + `GroupMember` (types).
 */

import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import type { GroupMember } from "@hotel-erp/domain-types";

export const groupMembersKeys = {
  all: ["group-members"] as const,
  detail: () => [...groupMembersKeys.all, "detail"] as const,
};

export function useGroupMembers() {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  return useQuery<GroupMember[], ApiError>({
    queryKey: groupMembersKeys.detail(),
    queryFn: async () => {
      const client = createApiClient({ session });
      // Garantit l'émission de `X-Group-Id` par parité avec les autres
      // hooks du portail groupe (cf. `useGroupDashboard`).
      client.setGroup(groupId);
      const res = await client.group.listMembers();
      return res.data;
    },
    enabled: !!session && !!groupId,
    // Données RH sensibles au temps mais le portail groupe n'a pas de
    // mode hors-ligne — 60 s suffit. Pas de cache stale : on est sur
    // une vue administrative, l'utilisateur peut avoir besoin d'un état
    // frais après une révocation.
    staleTime: 0,
    refetchInterval: 60_000,
  });
}