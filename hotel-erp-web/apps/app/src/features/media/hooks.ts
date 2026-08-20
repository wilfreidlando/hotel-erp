"use client";

/**
 * Phase 1 — Hooks React Query pour les médias polymorphiques.
 *
 * Un seul set de hooks sert TOUS les modules consommateurs (M2, M3,
 * M34, M16, M39, M1, M4). La paire (subject_type, subject_id, kind)
 * discrimine l'usage.
 *
 * Cache key : `[subject_type, subject_id, kind]` — invalidation
 * ciblée par `MediaClient.upload/delete/update`.
 */

import {
  useQuery,
  useMutation,
  useQueryClient,
  type UseQueryOptions,
} from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import {
  ApiError,
} from "@hotel-erp/api-client";
import {
  type ListMediaArgs,
  type MediaAttachment,
  type MediaUrlResponse,
  type UploadMediaArgs,
  type UUID,
} from "@hotel-erp/domain-types";

/**
 * Query clé pour les médias. Regroupe tout par (subject_type, subject_id, kind).
 * Permet l'invalidation ciblée par `MediaClient.upload/delete`.
 */
export const mediaQueryKeys = {
  all: ["media"] as const,
  forSubject: (subjectType: string, subjectId: string, kind?: string) =>
    ["media", subjectType, subjectId, kind ?? "__all__"] as const,
  detail: (id: string) => ["media", "detail", id] as const,
};

/**
 * Liste les médias d'un subject (filtré par kind optionnel).
 */
export function useSubjectMedia(args: ListMediaArgs, options?: { enabled?: boolean }) {
  const { session } = useSessionContext();
  return useQuery<MediaAttachment[]>({
    queryKey: mediaQueryKeys.forSubject(args.subject_type, args.subject_id, args.kind),
    queryFn: async () => {
      if (!session) return [];
      const client = createApiClient({ session });
      return client.media.list(args);
    },
    enabled: (options?.enabled ?? true) && !!session,
    staleTime: 30_000,
  });
}

/**
 * Upload d'un nouveau média. Invalide la query du subject
 * correspondant.
 */
export function useUploadMedia() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<MediaAttachment, ApiError, UploadMediaArgs>({
    mutationFn: async (input) => {
      if (!session) throw new Error("Session absente");
      const client = createApiClient({ session });
      return client.media.upload(input);
    },
    onSuccess: (data, vars) => {
      qc.invalidateQueries({
        queryKey: mediaQueryKeys.forSubject(vars.subject_type, vars.subject_id, vars.kind),
      });
      qc.invalidateQueries({
        queryKey: mediaQueryKeys.forSubject(vars.subject_type, vars.subject_id),
      });
      toast.success("Média ajouté.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

/**
 * Soft delete d'un média. Invalide la query du subject.
 */
export function useDeleteMedia() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, { id: UUID; subjectType: string; subjectId: string; kind: string }>({
    mutationFn: async ({ id }) => {
      if (!session) throw new Error("Session absente");
      const client = createApiClient({ session });
      await client.media.delete(id);
    },
    onSuccess: (_, vars) => {
      qc.invalidateQueries({
        queryKey: mediaQueryKeys.forSubject(vars.subjectType, vars.subjectId, vars.kind),
      });
      toast.success("Média supprimé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

/**
 * Réordonne les médias d'un même triplet (subject_type, subject_id, kind).
 */
export function useReorderMedia() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    void,
    ApiError,
    { id: UUID; order: number; subjectType: string; subjectId: string; kind: string }
  >({
    mutationFn: async ({ id, order }) => {
      if (!session) throw new Error("Session absente");
      const client = createApiClient({ session });
      await client.media.reorder(id, order);
    },
    onSuccess: (_, vars) => {
      qc.invalidateQueries({
        queryKey: mediaQueryKeys.forSubject(vars.subjectType, vars.subjectId, vars.kind),
      });
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

/**
 * RGPD — anonymise un média.
 */
export function useAnonymiseMedia() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    MediaAttachment,
    ApiError,
    { id: UUID; subjectType: string; subjectId: string; kind: string }
  >({
    mutationFn: async ({ id }) => {
      if (!session) throw new Error("Session absente");
      const client = createApiClient({ session });
      return client.media.anonymise(id);
    },
    onSuccess: (data, vars) => {
      qc.invalidateQueries({
        queryKey: mediaQueryKeys.forSubject(vars.subjectType, vars.subjectId, vars.kind),
      });
      toast.success("Média anonymisé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}