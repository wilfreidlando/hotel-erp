"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { getApiClient, ApiError } from "@/lib/api-client";
import { queryKeys } from "@/lib/query-client";
import { useToast } from "@/components/ui/toast";
import { useTranslations } from "next-intl";
import type {
  AssignRoomInput,
  CreateRoomInput,
  Room,
  RoomStatus,
  UpdateRoomInput,
} from "@hotel-erp/domain-types";

export function useCreateRoom() {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Room, ApiError, CreateRoomInput>({
    mutationFn: async (input) => {
      const client = getApiClient();
      const res = await client.createRoom(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      toast.success("Chambre créée avec succès.");
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useUpdateRoom() {
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Room, ApiError, { id: string; input: UpdateRoomInput }>({
    mutationFn: async ({ id, input }) => {
      const client = getApiClient();
      const res = await client.updateRoom(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.detail(data.id) });
      toast.success("Chambre mise à jour.");
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useAssignRoom() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("room.messages");
  return useMutation<Room, ApiError, { id: string; input: AssignRoomInput }>({
    mutationFn: async ({ id, input }) => {
      const client = getApiClient();
      const res = await client.assignRoom(id, input);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.rooms.detail(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      qc.invalidateQueries({ queryKey: ["rooms", "rack"] });
      toast.success(t("assigned"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useSetRoomStatus() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("room.messages");
  return useMutation<Room, ApiError, { id: string; status: RoomStatus; reason?: string }>({
    mutationFn: async ({ id, status, reason }) => {
      const client = getApiClient();
      const res = await client.setRoomStatus(id, status, reason);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.rooms.detail(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      qc.invalidateQueries({ queryKey: ["rooms", "rack"] });
      toast.success(t("statusUpdated"));
    },
    onError: (err) => toast.error(err.message),
  });
}

export function useMarkHousekeepingDone() {
  const qc = useQueryClient();
  const toast = useToast();
  const t = useTranslations("room.messages");
  return useMutation<Room, ApiError, string>({
    mutationFn: async (id) => {
      const client = getApiClient();
      const res = await client.markHousekeepingDone(id);
      return res.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: queryKeys.rooms.detail(data.id) });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      qc.invalidateQueries({ queryKey: ["rooms", "rack"] });
      toast.success(t("housekeepingDone"));
    },
    onError: (err) => toast.error(err.message),
  });
}
