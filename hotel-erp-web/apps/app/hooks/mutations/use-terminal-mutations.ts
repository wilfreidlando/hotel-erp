"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import { useToast } from "@/components/ui/toast";
import { useTranslations } from "next-intl";
import type { RegisterTerminalInput, Terminal } from "@hotel-erp/domain-types";

export function useRegisterTerminal() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("terminal.messages");
  return useMutation<Terminal, ApiError, RegisterTerminalInput>({
    mutationFn: async (input) => {
      const client = getApiClient();
      const res = await client.registerTerminal(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.terminals.all });
      toast.success(t("registered"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useRevokeTerminal() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("terminal.messages");
  return useMutation<Terminal, ApiError, { id: string; reason: string }>({
    mutationFn: async ({ id, reason }) => {
      const client = getApiClient();
      const res = await client.revokeTerminal(id, reason);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.terminals.all });
      toast.success(t("revoked"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useDecommissionTerminal() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("terminal.messages");
  return useMutation<Terminal, ApiError, { id: string; reason: string }>({
    mutationFn: async ({ id, reason }) => {
      const client = getApiClient();
      const res = await client.decommissionTerminal(id, reason);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.terminals.all });
      toast.success(t("decommissioned"));
    },
    onError: (err) => toast.error(err.message),
  });
}
