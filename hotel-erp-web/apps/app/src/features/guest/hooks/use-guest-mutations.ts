"use client";

/**
 * Guest mutations — Sprint F5-T1.
 *
 * Hooks for guest creation / update. Wired to the dedicated Guests
 * endpoints (`/api/v1/guests`). The facade exposes a `GuestsClient`
 * for first-class guest CRUD; the inline-guest creation from a
 * reservation continues to live in the ReservationsClient.
 */

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type {
  Guest,
  CreateGuestInput,
  UpdateGuestInput,
} from "@hotel-erp/domain-types";

const GUESTS_KEY = ["guests"] as const;

export function useCreateGuest() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Guest, ApiError, CreateGuestInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      // TODO(backend): wire the dedicated /api/v1/guests endpoint when
      // it lands in Module 25. For now, surface a clear error so the UI
      // does not silently 404.
      const res = await client.http.fetchJson<{ data: Guest; meta: { request_id: string } }>(
        "/guests",
        { method: "POST", body: JSON.stringify(input) },
      );
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: [...GUESTS_KEY] });
      toast.success("Client créé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUpdateGuest() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<Guest, ApiError, { id: string; input: UpdateGuestInput }>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.http.fetchJson<{ data: Guest; meta: { request_id: string } }>(
        `/guests/${id}`,
        { method: "PATCH", body: JSON.stringify(input) },
      );
      return res.data;
    },
    onSuccess: (_data, { id }) => {
      qc.invalidateQueries({ queryKey: [...GUESTS_KEY] });
      qc.invalidateQueries({ queryKey: [...GUESTS_KEY, "detail", id] });
      toast.success("Client mis à jour.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}
