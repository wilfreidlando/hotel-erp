/**
 * Shared PowerSync database singleton.
 *
 * The (terminal) layout mounts <OfflineProvider> first (which opens the
 * DB and `setPowerSyncDb(db)` here), then <RepositoryProvider mode="terminal">
 * reads it via `getPowerSyncDb()`. This guarantees a single DB instance
 * per session.
 */

import type { PowerSyncDatabase } from "@powersync/web";

let db: PowerSyncDatabase | null = null;

export function setPowerSyncDb(instance: PowerSyncDatabase | null): void {
  db = instance;
}

export function getPowerSyncDb(): PowerSyncDatabase | null {
  return db;
}
