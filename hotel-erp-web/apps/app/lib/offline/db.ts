/**
 * Dexie database — local IndexedDB schema for the Hotel ERP offline layer.
 *
 * Design notes
 * ------------
 * 1. The schema is intentionally FLATTER than the API DTO. The `CachedRoom`
 *    row is a projection of the API `Room` resource, plus two offline-only
 *    fields: `lamport_seq` (for LWW conflict resolution on reconnect) and
 *    `dirty` (a flag indicating "this row was changed locally and still
 *    needs to be pushed"). `CachedRoomCategory` is a slim reference
 *    projection, no dirty flag — category data is read-mostly.
 *
 * 2. The pending-mutation table stores everything the sync driver needs to
 *    replay a failed or queued write: HTTP method, full URL, JSON body,
 *    timestamps, attempt count and last error. The driver reads rows in
 *    `createdAt` order to preserve causality.
 *
 * 3. `CachedResponse` is a URL-keyed response cache used by hooks to
 *    serve reads from IndexedDB when the network is unavailable. It is
 *    NOT what `getRoom`/`listRooms` read from — those go to the
 *    `rooms` table (the API already returns a normalised shape).
 *
 * 4. The Dexie class is a singleton (`db`) and is only instantiated on
 *    the browser side. Importing this module on the server is safe
 *    because the lazy-init guard throws a clear error before any
 *    IndexedDB call.
 *
 * 5. The shared row types (`CachedRoom`, `CachedRoomCategory`,
 *    `PendingMutation`, `CachedResponse`, `PendingMutationStatus`,
 *    `ListRoomsFilter`, `SyncStatus`, `SyncEvent`) live in `./types.ts`
 *    so that downstream hooks and UI code can import them WITHOUT pulling
 *    in the Dexie implementation. We re-export them here for convenience.
 */

import Dexie, { type Table } from "dexie";

// Shared types — re-exported from ./types so consumers can use a single
// import path (`@/lib/offline/db`) for the schema and the rows alike.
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

// `CachedRoom` is the canonical row name used everywhere in the project.
// We re-alias it here so the table declarations and helpers can use a
// single short name.
import type {
  CachedRoom,
  CachedRoomCategory,
  PendingMutation,
  CachedResponse,
} from "./types";

// ---------------------------------------------------------------------------
// Database
// ---------------------------------------------------------------------------

/**
 * The Dexie database. One singleton per browser origin.
 *
 * To inspect / wipe in production: `indexedDB.deleteDatabase("hotel-erp-offline")`.
 */
export class HotelErpOfflineDB extends Dexie {
  rooms!: Table<CachedRoom, string>;
  roomCategories!: Table<CachedRoomCategory, string>;
  pendingMutations!: Table<PendingMutation, number>;
  cachedResponses!: Table<CachedResponse, string>;

  constructor() {
    super("hotel-erp-offline");

    // v1 — initial schema. Bump the version whenever a field is added,
    // removed or its index changes; Dexie will run the upgrade inside a
    // single transaction.
    this.version(1).stores({
      // Primary key first, then secondary indexes. Dexie supports
      // compound `[a+b]` indexes for future use, but we keep things
      // single-column to keep types predictable.
      rooms: "id, establishment_id, status, dirty, updated_at",
      roomCategories: "id, code",
      // `status` and `createdAt` are both indexed because the sync
      // driver queries by status and re-orders by createdAt on every
      // pass.
      pendingMutations: "++id, status, createdAt",
      // `cachedResponses` is a key-value store; the PK is the URL key.
      cachedResponses: "key, cachedAt",
    });
  }
}

// ---------------------------------------------------------------------------
// Singleton (lazy — safe to import on the server)
// ---------------------------------------------------------------------------

let _db: HotelErpOfflineDB | null = null;

/**
 * Returns the shared Dexie instance. Throws if called from a non-browser
 * environment (SSR, Node test runner without polyfills).
 */
export function getDb(): HotelErpOfflineDB {
  if (typeof indexedDB === "undefined") {
    throw new Error(
      "[offline] HotelErpOfflineDB requires a browser environment with IndexedDB support. " +
        "Wrap calls in `typeof window !== 'undefined'` guards when running in SSR.",
    );
  }
  if (!_db) {
    _db = new HotelErpOfflineDB();
  }
  return _db;
}

/**
 * Shared Dexie singleton. Most call sites should import this directly:
 *
 * ```ts
 * import { db } from "@/lib/offline/db";
 * const room = await db.rooms.get("...");
 * ```
 *
 * The export is a Proxy that lazily resolves the underlying instance on
 * first access. This keeps the module importable from server code paths
 * (which never call into `db.*`) without crashing at module load.
 */
export const db: HotelErpOfflineDB = new Proxy({} as HotelErpOfflineDB, {
  get(_target, prop) {
    return Reflect.get(getDb(), prop);
  },
  has(_target, prop) {
    return Reflect.has(getDb(), prop);
  },
});
