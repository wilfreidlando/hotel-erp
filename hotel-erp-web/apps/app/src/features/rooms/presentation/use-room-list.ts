"use client";

import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { queryKeys } from "@hotel-erp/query";
import type { PaginatedResult, Room } from "@hotel-erp/domain-types";

/**
 * Server-side rooms list. Reads from the live API (not PowerSync)
 * because rooms are filtered/sorted by the back-office — only the
 * terminal route uses the offline PowerSync variant.
 */
export function useRoomList(params?: {
  building?: string;
  floor?: number;
  wing?: string;
  status?: Room["status"];
  bed_type?: string;
  room_category_id?: string;
  available?: boolean;
  search?: string;
  page?: number;
  per_page?: number;
}) {
  const { session } = useSessionContext();
  return useQuery<PaginatedResult<Room>>({
    queryKey: queryKeys.rooms.list(params as Record<string, unknown>),
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.rooms.listRooms(params);
    },
    enabled: !!session,
  });
}
