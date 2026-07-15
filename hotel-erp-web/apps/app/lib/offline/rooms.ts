/**
 * Typed read/write helpers for the `rooms` Dexie table.
 *
 * This is the *only* file in `lib/offline/` that knows the shape of
 * `CachedRoom` for reads. UI hooks wrap these helpers in React Query
 * queries; mutations go through the queue (`./queue.ts`) and the
 * sync driver (`./sync.ts`).
 *
 * The split between "API-fed" and "user-fed" rows
 * ----------------------------------------------------
 *   - `upsertRoom()` is the user-fed path. It ALWAYS sets
 *     `dirty = true` so the sync driver knows the row is unsynced.
 *   - `cacheRoomsFromApi()` is the API-fed path. It ALWAYS sets
 *     `dirty = false`. Hooks call this after a successful
 *     `GET /rooms` to refresh the local view.
 *
 * This split is what lets the UI distinguish "local edit" (pending
 * badge) from "synced from server" (clean).
 */

import { db } from "./db";
import type { CachedRoom, ListRoomsFilter } from "./types";

// ---------------------------------------------------------------------------
// Extended filter (adds the local-only "dirtyOnly" flag)
// ---------------------------------------------------------------------------

/**
 * `RoomFilter` extends the public `ListRoomsFilter` with one local-only
 * flag, `dirtyOnly`, that lets a caller ask for "rooms still pending a
 * push". Kept separate from the public filter so the shared type stays
 * the simple API-shaped filter the rest of the app sees.
 */
export interface RoomFilter extends ListRoomsFilter {
  dirtyOnly?: boolean;
}

// ---------------------------------------------------------------------------
// Reads
// ---------------------------------------------------------------------------

/** Fetch a single room by id. Returns `undefined` if not cached. */
export async function getRoom(id: string): Promise<CachedRoom | undefined> {
  if (!id) return undefined;
  return db.rooms.get(id);
}

/**
 * List rooms, optionally filtered. Results are returned in `number`
 * order (lexicographic) which is the same order the API returns by
 * default and gives the UI a stable layout.
 *
 * Accepts the `RoomFilter` shape (which extends the public
 * `ListRoomsFilter` with the `dirtyOnly` flag for local-only use).
 */
export async function listRooms(filter: RoomFilter = {}): Promise<CachedRoom[]> {
  let coll = db.rooms.orderBy("number");
  const rows = await coll.toArray();

  return rows.filter((row) => {
    if (filter.establishment_id && row.establishment_id !== filter.establishment_id) {
      return false;
    }
    if (filter.status && row.status !== filter.status) {
      return false;
    }
    if (filter.category && row.category !== filter.category) {
      return false;
    }
    if (filter.floor != null && row.floor !== filter.floor) {
      return false;
    }
    if (filter.dirtyOnly && !row.dirty) {
      return false;
    }
    return true;
  });
}

// ---------------------------------------------------------------------------
// Writes
// ---------------------------------------------------------------------------

/**
 * Insert or update a room. Forces `dirty = true` and refreshes
 * `updated_at`. Use this for any user-initiated write.
 *
 * The row is also written through the pending-mutation queue at the
 * call site (e.g. the mutation hook), not here — this function only
 * touches the local `rooms` table.
 */
export async function upsertRoom(room: CachedRoom): Promise<void> {
  const next: CachedRoom = {
    ...room,
    dirty: true,
    updated_at: new Date().toISOString(),
  };
  await db.rooms.put(next);
}

/**
 * Flip the `dirty` flag of an existing row to `true` without otherwise
 * modifying it. Useful when an external system (e.g. a background
 * reconciler) decides the row needs to be re-pushed but the
 * user-visible fields haven't changed.
 */
export async function markRoomDirty(id: string): Promise<void> {
  if (!id) return;
  const existing = await db.rooms.get(id);
  if (!existing) return;
  await db.rooms.update(id, { dirty: true, updated_at: new Date().toISOString() });
}

/**
 * API-fed path: bulk-insert rooms from a server response. Always
 * sets `dirty = false`. Existing dirty rows are NOT overwritten —
 * local edits win over server data until the local write is
 * successfully pushed.
 *
 * Returns the number of rows that were actually written.
 */
export async function cacheRoomsFromApi(rooms: readonly CachedRoom[]): Promise<number> {
  if (rooms.length === 0) return 0;
  const now = new Date().toISOString();

  // Resolve which ids the server just sent. For each one, if the
  // local copy is dirty, skip it (local wins until sync pushes it).
  const incomingIds = new Set(rooms.map((r) => r.id));
  const existing = await db.rooms.bulkGet([...incomingIds]);
  const dirtyIds = new Set<string>();
  existing.forEach((row) => {
    if (row && row.dirty) dirtyIds.add(row.id);
  });

  const cleanRows: CachedRoom[] = rooms
    .filter((r) => !dirtyIds.has(r.id))
    .map((r) => ({ ...r, dirty: false, updated_at: r.updated_at ?? now }));

  if (cleanRows.length === 0) return 0;
  await db.rooms.bulkPut(cleanRows);
  return cleanRows.length;
}
