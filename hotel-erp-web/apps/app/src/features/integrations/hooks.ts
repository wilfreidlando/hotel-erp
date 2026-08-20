"use client";

import {
  useQuery,
  useMutation,
  useQueryClient,
  keepPreviousData,
} from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type {
  CreateIntegrationInput,
  IncidentSeverity,
  Integration,
  IntegrationIncident,
  IntegrationStatus,
  IntegrationType,
  PaginatedResult,
  UpdateIntegrationInput,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * Module 5 — Integrations hooks.
 *
 * Mirrors `IntegrationsClient` and exposes CRUD + health-test +
 * incidents against the backend `/integrations` resource.
 */

export interface ListIntegrationArgs {
  type?: IntegrationType;
  status?: IntegrationStatus;
}

export function useIntegrationList(args?: ListIntegrationArgs) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Integration>>({
    queryKey: ["integrations", "list", args ?? {}],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.integrations.list(args);
    },
    enabled: !!session,
    placeholderData: keepPreviousData,
  });
}

export function useIntegration(id: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<Integration | null>({
    queryKey: id ? ["integrations", "detail", id] : ["integrations", "detail", "noop"],
    queryFn: async (): Promise<Integration | null> => {
      if (!id) return null;
      const client = createApiClient({ session });
      const res = await client.integrations.get(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });
}

export function useCreateIntegration() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Integration, ApiError, CreateIntegrationInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.integrations.create(input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: ["integrations", "list"] });
      qc.invalidateQueries({ queryKey: ["integrations", "detail", data.id] });
      toast.success(`Connecteur ${data.name} créé.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUpdateIntegration() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    Integration,
    ApiError,
    { id: UUID; input: UpdateIntegrationInput }
  >({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.integrations.update(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: ["integrations", "list"] });
      qc.invalidateQueries({ queryKey: ["integrations", "detail", data.id] });
      toast.success(`${data.name} mis à jour.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteIntegration() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<{ id: UUID }, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.integrations.delete(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["integrations", "list"] });
      toast.success("Connecteur supprimé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useTestIntegration() {
  const { session } = useSessionContext();
  const toast = useToast();
  return useMutation<{ success: boolean; message: string }, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.integrations.testConnection(id);
      return res.data;
    },
    onSuccess: (result) => {
      if (result.success) toast.success(`Test OK : ${result.message}`);
      else toast.error(`Échec : ${result.message}`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useIntegrationIncidents(
  integrationId: UUID | undefined,
  args?: { severity?: IncidentSeverity },
) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<IntegrationIncident>>({
    queryKey: integrationId
      ? ["integrations", "incidents", integrationId, args ?? {}]
      : ["integrations", "incidents", "noop"],
    queryFn: async () => {
      if (!integrationId) {
        return {
          data: [],
          items: [],
          nextCursor: null,
          meta: {} as PaginatedResult<IntegrationIncident>["meta"],
        };
      }
      const client = createApiClient({ session });
      return client.integrations.listIncidents({
        integration_id: integrationId,
        severity: args?.severity,
      });
    },
    enabled: !!session && !!integrationId,
  });
}
