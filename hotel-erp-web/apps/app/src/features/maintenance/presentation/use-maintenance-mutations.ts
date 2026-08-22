"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { queryKeys } from "@hotel-erp/query";
import type {
  CloseMaintenanceTicketInput,
  MaintenanceTicket,
  OpenMaintenanceTicketInput,
} from "@hotel-erp/domain-types";

/**
 * Open a maintenance ticket.
 *
 * Side-effect handled by the backend:
 *   - The targeted `room_id` transitions to `blocked` with reason
 *     `MAINTENANCE` via the shared `BlockRoomAction`.
 *   - If the room is already blocked (another ticket open), it is left
 *     as-is — multiple concurrent tickets can coexist.
 *   - The actor is recorded as `opened_by_user_id` (server resolves
 *     it from the Sanctum token).
 *
 * The frontend never sets `opened_by_user_id` nor `lamport_seq` for
 * the online backoffice flow; those are server-managed.
 */
export function useOpenMaintenanceTicket() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<MaintenanceTicket, ApiError, OpenMaintenanceTicketInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.maintenance.openTicket(input);
      return res.data;
    },
    onSuccess: (ticket) => {
      qc.invalidateQueries({ queryKey: queryKeys.maintenance.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      toast.success(`Ticket ouvert : ${ticket.title}`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

/**
 * Close a maintenance ticket.
 *
 * Backend rules (CloseMaintenanceTicketAction):
 *   - Throws `InvalidMaintenanceTicketTransitionException` if the ticket
 *     is already in a terminal state (CLOSED or CANCELLED).
 *   - Sets `closed_at` and `closed_by_user_id`.
 *   - Writes the optional `resolution_note`.
 *   - Unblocks the room only when no other OPEN/IN_PROGRESS/RESOLVED
 *     ticket remains for that room.
 */
export function useCloseMaintenanceTicket() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    MaintenanceTicket,
    ApiError,
    { id: string; input?: CloseMaintenanceTicketInput }
  >({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.maintenance.closeTicket(id, input ?? {});
      return res.data;
    },
    onSuccess: (ticket) => {
      qc.invalidateQueries({ queryKey: queryKeys.maintenance.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      toast.success(`Ticket résolu : ${ticket.title}`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

/**
 * Move an OPEN ticket to IN_PROGRESS.
 *
 * Allowed only from OPEN. The MaintenanceTicketStatus state machine
 * (`canTransitionTo`) is the single source of truth -- the backend
 * returns 422 via `InvalidMaintenanceTicketTransitionException` if
 * the transition isn't valid; we surface that as a toast.
 */
export function useStartMaintenanceTicket() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<MaintenanceTicket, ApiError, string>({
    mutationFn: async (id) => {
      const client = createApiClient({ session });
      const res = await client.maintenance.startTicket(id);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.maintenance.all });
      toast.success("Prise en charge enregistrée (IN_PROGRESS).");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

/**
 * Move an IN_PROGRESS ticket to RESOLVED. Stamps `resolved_at`.
 *
 * The room stays BLOCKED -- `closeTicket` is the one that unblocks
 * once the operator is satisfied with the fix.
 */
export function useResolveMaintenanceTicket() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    MaintenanceTicket,
    ApiError,
    {
      id: string;
      resolution_note?: string;
      parts_used?: Array<{ stock_item_id: string; quantity: number }>;
    }
  >({
    mutationFn: async ({ id, resolution_note, parts_used }) => {
      const client = createApiClient({ session });
      const res = await client.maintenance.resolveTicket(id, {
        resolution_note: resolution_note ?? null,
        parts_used,
      });
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.maintenance.all });
      qc.invalidateQueries({ queryKey: queryKeys.inventory.all });
      toast.success("Ticket résolu (RESOLVED).");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

/**
 * Cancel a ticket (false alarm / superseded). Allowed from any
 * non-terminal state; unblocks the room if it's the last active ticket.
 */
export function useCancelMaintenanceTicket() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    MaintenanceTicket,
    ApiError,
    { id: string; reason?: string }
  >({
    mutationFn: async ({ id, reason }) => {
      const client = createApiClient({ session });
      const res = await client.maintenance.cancelTicket(id, {
        reason: reason ?? null,
      });
      return res.data;
    },
    onSuccess: (ticket) => {
      qc.invalidateQueries({ queryKey: queryKeys.maintenance.all });
      qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
      toast.success(`Ticket annulé : ${ticket.title}`);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}
