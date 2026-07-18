"use client";

import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import type { GroupDashboard, UUID } from "@hotel-erp/domain-types";

/**
 * Group-level dashboard hook (Sprint "Chain Dashboard").
 *
 * Used by `/dashboard/chain` to render the aggregated KPIs for
 * a chain owner (KPIs across every hotel in the group, plus a
 * per-hotel comparison table).
 */
export const groupDashboardKeys = {
  all: ["group-dashboard"] as const,
  detail: (groupId?: UUID) =>
    [...groupDashboardKeys.all, "detail", groupId ?? "all"] as const,
};

export function useGroupDashboard(groupId: UUID | undefined) {
  const { session } = useSessionContext();
  return useQuery<GroupDashboard, ApiError>({
    queryKey: groupDashboardKeys.detail(groupId),
    queryFn: async () => {
      if (!groupId) {
        throw new Error("groupId is required");
      }
      const client = createApiClient({ session });
      const res = await client.establishments.groupDashboard(groupId);
      return res.data;
    },
    enabled: !!session && !!groupId,
    refetchInterval: 60_000, // refresh every minute — KPIs are time-sensitive
  });
}
