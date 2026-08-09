"use client";

import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import type { GroupBrand, UUID } from "@hotel-erp/domain-types";

/**
 * Group brands — hooks TanStack Query (lecture seule).
 *
 * Surface `(group)` — portail siège client (ADR-0031, D-006).
 *
 * Une marque est un **attribut de regroupement** : ni portail, ni
 * rôles, ni données d'exploitation. Les écrans Marques du portail
 * groupe se contentent de présenter la liste et la fiche. Pas
 * d'écriture locale (cf. `definition-of-done.md` §6 — un écran CRUD
 * sans circuit de remontée n'écrit pas).
 *
 * ⚠️ **Aucun identifiant de groupe n'est passé en paramètre.** Le
 * périmètre est résolu côté serveur par `EnsureGroupContext` à
 * partir de l'en-tête `X-Group-Id` émis par `HttpClient.setGroup()`.
 */

export const groupBrandKeys = {
  all: ["group-brands"] as const,
  list: () => [...groupBrandKeys.all, "list"] as const,
  detail: (id: UUID) => [...groupBrandKeys.all, "detail", id] as const,
};

export function useGroupBrandList() {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  return useQuery<GroupBrand[], ApiError>({
    queryKey: groupBrandKeys.list(),
    queryFn: async () => {
      const client = createApiClient({ session });
      // Garantit l'émission de `X-Group-Id` même si la factory n'a pas
      // été initialisée avec un `groupId` explicite.
      client.setGroup(groupId);
      const res = await client.group.listBrands();
      return res.data;
    },
    enabled: !!session && !!groupId,
    staleTime: 30_000,
  });
}

export function useGroupBrand(id: UUID | undefined) {
  const { session } = useSessionContext();
  const groupId = session?.groupId ?? null;
  return useQuery<GroupBrand | null, ApiError>({
    queryKey: groupBrandKeys.detail(id ?? ""),
    queryFn: async (): Promise<GroupBrand | null> => {
      if (!id) return null;
      const client = createApiClient({ session });
      client.setGroup(groupId);
      const res = await client.group.getBrand(id);
      return res.data;
    },
    enabled: !!session && !!groupId && !!id,
    staleTime: 30_000,
  });
}