"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { useEstablishmentId } from "@hotel-erp/state";
import type {
  CreateDepartmentInput,
  Department,
  PaginatedResult,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * Departments hooks (Sprint 6B-1.3 — Owner Journey Completion).
 *
 * The backend exposes `/departments` (full CRUD, tenant-scoped)
 * and `/establishments/{id}/departments` (nested alt path). We
 * use the top-level endpoint and filter client-side by the
 * current `establishmentId` for predictability.
 */
export const departmentKeys = {
  all: ["departments"] as const,
  list: (establishmentId?: string | null) =>
    [...departmentKeys.all, "list", establishmentId ?? "all"] as const,
};

export function useDepartmentList() {
  const { session } = useSessionContext();
  const establishmentId = useEstablishmentId();
  return useQuery<PaginatedResult<Department>>({
    queryKey: departmentKeys.list(establishmentId),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.establishments.listDepartments();
    },
    enabled: !!session,
    select: (data) => {
      if (!establishmentId) return data;
      return {
        ...data,
        data: data.data.filter((d) => d.establishment_id === establishmentId),
      };
    },
  });
}

export function useCreateDepartment() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Department, ApiError, CreateDepartmentInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.establishments.createDepartment(input);
      return res.data;
    },
    onSuccess: (dept) => {
      qc.invalidateQueries({ queryKey: departmentKeys.all });
      toast.success(`Département « ${dept.name} » créé.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUpdateDepartment() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    Department,
    ApiError,
    { id: UUID; input: Partial<CreateDepartmentInput> }
  >({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.establishments.updateDepartment(id, input);
      return res.data;
    },
    onSuccess: (dept) => {
      qc.invalidateQueries({ queryKey: departmentKeys.all });
      toast.success(`Département « ${dept.name} » mis à jour.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useDeleteDepartment() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<void, ApiError, UUID>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      await client.establishments.deleteDepartment(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: departmentKeys.all });
      toast.success("Département archivé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}
