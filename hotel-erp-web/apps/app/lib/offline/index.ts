/**
 * Barrel export for the offline layer.
 *
 * Importing from `@/lib/offline` (or `./offline`) is the supported way
 * to reach the public API. Internal helpers stay un-exported.
 *
 * Module map
 * ----------
 *   db.ts     — Dexie database + lazy singleton
 *   types.ts  — shared row types (CachedRoom, PendingMutation, SyncEvent, …)
 *   queue.ts  — enqueue / markInFlight / markDone / markFailed / markRetry / pending / clear
 *   sync.ts   — processQueue / onSync / startBackgroundSync / getStatus / queueSize
 *   rooms.ts  — getRoom / listRooms / upsertRoom / markRoomDirty / cacheRoomsFromApi
 *
 * Consumers (hooks in task 3, UI in task 4) should only import from
 * this file. If a new public symbol is needed, add it here — do not
 * reach into the sub-modules directly.
 */

// --- Storage (db.ts) -------------------------------------------------------
export {
  db,
  getDb,
  HotelErpOfflineDB,
} from "./db";

// --- Shared types (types.ts) ----------------------------------------------
// Re-exported from `./db` as well for convenience; the canonical home is
// `./types.ts` (no Dexie dependency) so hooks and tests can import them
// without pulling in the IndexedDB implementation.
export type {
  CachedRoom,
  CachedRoomCategory,
  PendingMutation,
  PendingMutationStatus,
  CachedResponse,
  ListRoomsFilter,
  SyncStatus,
  SyncEvent,
} from "./types";

// --- Write queue (queue.ts) ------------------------------------------------
export {
  enqueue,
  markInFlight,
  markDone,
  markFailed,
  markRetry,
  pending,
  clear as clearQueue,
  count as queueCount,
  cachedQueueSize,
} from "./queue";

// --- Background sync (sync.ts) --------------------------------------------
export {
  processQueue,
  onSync,
  startBackgroundSync,
  getStatus,
  queueSize,
  MAX_ATTEMPTS,
  SYNC_EVENT_NAME,
  type SyncListener,
} from "./sync";

// --- Rooms (rooms.ts) ------------------------------------------------------
export {
  getRoom,
  listRooms,
  upsertRoom,
  markRoomDirty,
  cacheRoomsFromApi,
  type RoomFilter,
} from "./rooms";
