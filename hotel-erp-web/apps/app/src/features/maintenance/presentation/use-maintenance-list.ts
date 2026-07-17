"use client";

import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { queryKeys } from "@hotel-erp/query";
import type {
  MaintenancePriority,
  MaintenanceTicket,
  MaintenanceTicketStatus,
  PaginatedResult,
} from "@hotel-erp/domain-types";

export interface UseMaintenanceListArgs {
  status?: MaintenanceTicketStatus;
  priority?: MaintenancePriority;
  room_id?: string;
  per_page?: number;
  page?: number;
}

/**
 * Live maintenance ticket list (backoffice route group).
 *
 * Filters are sent to the backend as query parameters — see
 * {@link hotel-erp-api/app/Http/Controllers/Api/V1/Maintenance/MaintenanceTicketController::index}.
 * The Maintenance controller accepts `status`, `room_id`, `priority`
 * and `per_page` (max 100).
 */
export function useMaintenanceList(args: UseMaintenanceListArgs = {}) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<MaintenanceTicket>>({
    queryKey: queryKeys.maintenance.list(args as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.maintenance.listTickets(args);
    },
    enabled: !!session,
  });
}

export function useMaintenanceTicket(id: string | null | undefined) {
  const { session } = useSessionContext();
  return useQuery<MaintenanceTicket | null>({
    queryKey: id
      ? queryKeys.maintenance.detail(id)
      : (["maintenance", "detail", "noop"] as const),
    queryFn: async (): Promise<MaintenanceTicket | null> => {
      if (!id) return null;
      const client = createApiClient({ session });
      const res = await client.maintenance.getTicket(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });
}
