"use client";

/**
 * Sprint M3 — Workflow executions hooks.
 *
 * Read paths (list / get / listLogs) + operator actions (approve /
 * reject). Mutations invalidate the workflow-executions queries so
 * the operator UI auto-refreshes.
 */

import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { queryKeys } from "@hotel-erp/query";
import { ApiError } from "@hotel-erp/api-client";
import type {
  ApiResponse,
  ApproveWorkflowStepInput,
  RejectWorkflowStepInput,
  WorkflowExecutionStatus,
  WorkflowExecutionWithDefinition,
  WorkflowStepLog,
  UUID,
} from "@hotel-erp/domain-types";

export interface ListExecutionsArgs {
  establishment_id?: UUID;
  status?: WorkflowExecutionStatus | WorkflowExecutionStatus[];
  entity_type?: string;
  page?: number;
  per_page?: number;
}

export const WORKFLOW_EXECUTIONS_KEY = ["configuration", "workflow-executions"] as const;

export function useWorkflowExecutions(args?: ListExecutionsArgs) {
  const { session } = useSessionContext();
  return useQuery<ApiResponse<WorkflowExecutionWithDefinition[]>>({
    queryKey: [...WORKFLOW_EXECUTIONS_KEY, "list", args ?? {}],
    queryFn: async (): Promise<ApiResponse<WorkflowExecutionWithDefinition[]>> => {
      if (!session) {
        return { data: [], meta: { request_id: "" } };
      }
      const client = createApiClient({ session });
      return client.workflowExecutions.list(args);
    },
    enabled: !!session,
  });
}

export function useWorkflowExecution(id: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<ApiResponse<WorkflowExecutionWithDefinition> | null>({
    queryKey: [...WORKFLOW_EXECUTIONS_KEY, "detail", id ?? ""],
    queryFn: async () => {
      if (!session || !id) return null;
      const client = createApiClient({ session });
      return client.workflowExecutions.get(id);
    },
    enabled: !!session && !!id,
  });
}

export function useWorkflowExecutionLogs(id: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<ApiResponse<WorkflowStepLog[]> | null>({
    queryKey: [...WORKFLOW_EXECUTIONS_KEY, "logs", id ?? ""],
    queryFn: async () => {
      if (!session || !id) return null;
      const client = createApiClient({ session });
      return client.workflowExecutions.listLogs(id);
    },
    enabled: !!session && !!id,
  });
}

export function useApproveWorkflowStep() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<WorkflowExecutionWithDefinition, ApiError, ApproveWorkflowStepInput>({
    mutationFn: async (input) => {
      if (!session) throw new Error("Non authentifié.");
      const client = createApiClient({ session });
      const res = await client.workflowExecutions.approve(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: WORKFLOW_EXECUTIONS_KEY });
      toast.success("Étape approuvée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useRejectWorkflowStep() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<WorkflowExecutionWithDefinition, ApiError, RejectWorkflowStepInput>({
    mutationFn: async (input) => {
      if (!session) throw new Error("Non authentifié.");
      const client = createApiClient({ session });
      const res = await client.workflowExecutions.reject(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: WORKFLOW_EXECUTIONS_KEY });
      toast.success("Étape rejetée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}