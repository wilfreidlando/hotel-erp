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
import { queryKeys } from "@hotel-erp/query";
import type {
  CreateHousekeepingTaskInput,
  HousekeepingTask,
  ListHousekeepingTasksArgs,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * Module 15 — Housekeeping hooks (Sprint 4).
 *
 * Workflow: PENDING → IN_PROGRESS → COMPLETED → INSPECTED.
 * Each transition is gated by the backend's
 * {@see \App\Domain\Housekeeping\Models\HousekeepingTaskStatus::canTransitionTo()}
 * state machine — invalid transitions return 422 via
 * {@see \App\Domain\Housekeeping\Exceptions\InvalidHousekeepingTransitionException}.
 */

export function useHousekeepingTaskList(args?: ListHousekeepingTasksArgs) {
  const { session } = useSessionContext();
  return useQuery<HousekeepingTask[]>({
    queryKey: queryKeys.housekeeping.list(
      args as unknown as Record<string, unknown> | undefined,
    ),
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.housekeeping.listTasks(args);
      return res.data;
    },
    enabled: !!session,
    placeholderData: keepPreviousData,
  });
}

export function usePlanHousekeepingTask() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<HousekeepingTask, ApiError, CreateHousekeepingTaskInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.housekeeping.planTask(input);
      return res.data;
    },
    onSuccess: (task) => {
      qc.invalidateQueries({ queryKey: ["housekeeping", "list"] });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      toast.success(`Tâche planifiée (${task.scheduled_date}).`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useStartHousekeepingTask() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<HousekeepingTask, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.housekeeping.startTask(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.housekeeping.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      toast.success("Tâche démarrée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export interface CompleteHousekeepingTaskVars {
  id: UUID;
  actual_minutes: number;
  notes?: string;
  products_used?: Array<{ stock_item_id: UUID; quantity: number }>;
}

export function useCompleteHousekeepingTask() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<HousekeepingTask, ApiError, CompleteHousekeepingTaskVars>({
    mutationFn: async ({ id, actual_minutes, notes, products_used }) => {
      const client = createApiClient({ session });
      const res = await client.housekeeping.completeTask(
        id,
        actual_minutes,
        notes,
        products_used,
      );
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.housekeeping.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      qc.invalidateQueries({ queryKey: queryKeys.inventory.all });
      toast.success("Tâche terminée — chambre repassée à propre.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export interface InspectHousekeepingTaskVars {
  id: UUID;
  inspection_notes?: string;
}

export function useInspectHousekeepingTask() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<HousekeepingTask, ApiError, InspectHousekeepingTaskVars>({
    mutationFn: async ({ id, inspection_notes }) => {
      const client = createApiClient({ session });
      const res = await client.housekeeping.inspectTask(id, inspection_notes);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.housekeeping.all });
      toast.success("Inspection validée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export interface CancelHousekeepingTaskVars {
  id: UUID;
  reason?: string;
}

export function useCancelHousekeepingTask() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<HousekeepingTask, ApiError, CancelHousekeepingTaskVars>({
    mutationFn: async ({ id, reason }) => {
      const client = createApiClient({ session });
      const res = await client.housekeeping.cancelTask(id, reason);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.housekeeping.all });
      toast.success("Tâche annulée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

/**
 * Reject an inspection (CDC M15 parcours 1 step 5: the gouvernante
 * signals an anomaly to be redone). The task is re-opened
 * (COMPLETED → IN_PROGRESS), the room is reset to `vacant_dirty`,
 * and `rework_count` is bumped.
 */
export interface RejectInspectionVars {
  id: UUID;
  reason: string;
}

export function useRejectHousekeepingInspection() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<HousekeepingTask, ApiError, RejectInspectionVars>({
    mutationFn: async ({ id, reason }) => {
      const client = createApiClient({ session });
      const res = await client.housekeeping.rejectInspection(id, reason);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.housekeeping.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      toast.success("Inspection rejetée — tâche rouverte pour reprise.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export interface ReassignTaskVars {
  id: UUID;
  assignedToUserId: string | null;
}

export function useReassignHousekeepingTask() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<HousekeepingTask, ApiError, ReassignTaskVars>({
    mutationFn: async ({ id, assignedToUserId }) => {
      const client = createApiClient({ session });
      const res = await client.housekeeping.reassignTask(id, assignedToUserId);
      return res.data;
    },
    onSuccess: (t) => {
      qc.invalidateQueries({ queryKey: queryKeys.housekeeping.all });
      toast.success(
        t.assigned_to_user_id
          ? "Tâche réassignée."
          : "Tâche désassignée.",
      );
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export interface SignalAnomalyVars {
  id: UUID;
  title: string;
  description: string;
}

export function useSignalMaintenanceAnomaly() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<HousekeepingTask, ApiError, SignalAnomalyVars>({
    mutationFn: async ({ id, title, description }) => {
      const client = createApiClient({ session });
      const res = await client.housekeeping.signalMaintenanceAnomaly(
        id,
        title,
        description,
      );
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.housekeeping.all });
      qc.invalidateQueries({ queryKey: queryKeys.maintenance.all });
      toast.success("Anomalie signalée — ticket M16 créé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export interface GenerateDailyPlanVars {
  date?: string;
}

export function useGenerateDailyHousekeepingPlan() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<HousekeepingTask[], ApiError, GenerateDailyPlanVars | void>({
    mutationFn: async (vars) => {
      const client = createApiClient({ session });
      const res = await client.housekeeping.generateDailyPlan(vars?.date);
      return res.data;
    },
    onSuccess: (tasks) => {
      qc.invalidateQueries({ queryKey: queryKeys.housekeeping.all });
      const count = Array.isArray(tasks) ? tasks.length : 0;
      toast.success(
        count > 0
          ? `Planning généré : ${count} tâche(s) créée(s).`
          : "Planning déjà à jour — aucune nouvelle tâche.",
      );
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}
