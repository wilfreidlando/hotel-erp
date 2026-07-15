/**
 * Shared types for the offline-first storage layer.
 *
 * This file is intentionally dependency-free so it can be imported from both
 * the browser (Dexie-backed implementation) and from tests. The backend-lead
 * task (`infra-offline-2-storage`) extends the same types when it lands the
 * real Dexie database.
 */

export interface CachedRoom {
  id: string;
  establishment_id: string;
  number: string;
  category: string;
  status: string;
  lamport_seq: number;
  floor: number;
  updated_at: string;
  dirty: boolean;
}

export interface CachedRoomCategory {
  id: string;
  code: string;
  name: string;
  max_occupancy: number;
  base_price: number;
}

export type PendingMutationStatus = "queued" | "in-flight" | "failed" | "done";

export interface PendingMutation {
  id: number;
  method: "POST" | "PATCH" | "PUT" | "DELETE";
  url: string;
  body: unknown;
  createdAt: number;
  attempts: number;
  lastAttemptAt: number | null;
  lastError: string | null;
  status: PendingMutationStatus;
}

export interface CachedResponse {
  key: string;
  response: unknown;
  cachedAt: number;
}

export interface ListRoomsFilter {
  establishment_id?: string;
  status?: string;
  category?: string;
  floor?: number;
}

export interface SyncStatus {
  online: boolean;
  queueSize: number;
  lastSyncAt: number | null;
}

export type SyncEvent =
  | { type: "start"; queueSize: number }
  | { type: "end"; ok: number; failed: number }
  | { type: "item-success"; id: number; method: string; url: string; result: unknown }
  | { type: "item-failure"; id: number; method: string; url: string; error: string };
