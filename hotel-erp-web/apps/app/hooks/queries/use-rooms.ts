"use client";

import { useQuery } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import type { PaginatedResult, Room, RoomRackResponse, RoomStatus, UUID } from "@hotel-erp/domain-types";

export interface ListRoomsParams {
  establishment_id?: UUID;
  status?: RoomStatus;
  room_type_id?: UUID;
  floor?: number;
  is_assignable?: boolean;
  search?: string;
}

export function useRooms(params?: ListRoomsParams) {
  return useQuery<PaginatedResult<Room>, ApiError>({
    queryKey: queryKeys.rooms.list(params as Record<string, unknown> | undefined),
    queryFn: async () => {
      const client = getApiClient();
      return client.listRooms(params);
    },
  });
}

export function useRoom(id: string | undefined) {
  return useQuery<{ data: Room; meta: unknown }, ApiError>({
    queryKey: queryKeys.rooms.detail(id ?? ""),
    queryFn: async () => {
      const client = getApiClient();
      return client.getRoom(id!) as Promise<{ data: Room; meta: unknown }>;
    },
    enabled: !!id,
  });
}

export function useRoomsRack(params: { establishment_id: string; date?: string; floor?: number }) {
  return useQuery<RoomRackResponse, ApiError>({
    queryKey: queryKeys.rooms.rack(params) as readonly unknown[],
    queryFn: async () => {
      const client = getApiClient();
      return client.getRoomsRack(params);
    },
    enabled: !!params.establishment_id,
  });
}
