"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import { useToast } from "@/components/ui/toast";
import { useTranslations } from "next-intl";
import type {
  CreateDocumentSequenceInput,
  DocumentSequence,
  UpdateDocumentSequenceInput,
} from "@hotel-erp/domain-types";

export function useCreateDocumentSequence() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("configuration.messages");
  return useMutation<DocumentSequence, ApiError, CreateDocumentSequenceInput>({
    mutationFn: async (input) => {
      const client = getApiClient();
      const res = await client.createDocumentSequence(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.documentSequences.all });
      toast.success(t("sequenceCreated"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useUpdateDocumentSequence() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("configuration.messages");
  return useMutation<DocumentSequence, ApiError, { id: string; input: UpdateDocumentSequenceInput }>({
    mutationFn: async ({ id, input }) => {
      const client = getApiClient();
      const res = await client.updateDocumentSequence(id, input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.documentSequences.all });
      toast.success(t("sequenceUpdated"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useDeleteDocumentSequence() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("configuration.messages");
  return useMutation<{ id: string }, ApiError, string>({
    mutationFn: async (id) => {
      const client = getApiClient();
      const res = await client.deleteDocumentSequence(id);
      return { id: res.data.id };
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.documentSequences.all });
      toast.success(t("sequenceDeleted"));
    },
    onError: (err) => toast.error(err.message),
  });
}
