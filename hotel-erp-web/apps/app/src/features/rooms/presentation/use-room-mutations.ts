"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { queryKeys } from "@hotel-erp/query";
import type { Room, RoomStatus } from "@hotel-erp/domain-types";

export function useChangeRoomStatus() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    Room,
    ApiError,
    { id: string; status: RoomStatus; reason?: string; lamport_seq?: number | null }
  >({
    mutationFn: async (args) => {
      const client = createApiClient({ session });
      const res = await client.rooms.setStatus(args.id, {
        status: args.status,
        reason: args.reason,
        lamport_seq: args.lamport_seq ?? null,
      });
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.detail(data.id) });
      toast.success(`Chambre ${data.number} mise à jour (${data.status_label ?? data.status}).`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useBlockRoom() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Room, ApiError, { id: string; reason: string; until?: string }>({
    mutationFn: async ({ id, reason, until }) => {
      const client = createApiClient({ session });
      const res = await client.rooms.block(id, {
        block_reason: "MAINTENANCE",
        blocked_until: until ?? null,
        reason,
      });
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      toast.success(`Chambre ${data.number} bloquée.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUnblockRoom() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Room, ApiError, { id: string; reason?: string }>({
    mutationFn: async ({ id, reason }) => {
      const client = createApiClient({ session });
      const res = await client.rooms.unblock(id, reason ?? null);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      toast.success(`Chambre ${data.number} débloquée.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useMarkHousekeepingDone() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Room, ApiError, string>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.rooms.markHousekeepingDone(id);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.detail(data.id) });
      toast.success(`Chambre ${data.number} marquée propre.`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}
