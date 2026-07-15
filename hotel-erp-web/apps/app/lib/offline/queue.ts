/**
 * Write queue — durable staging area for offline mutations.
 *
 * Every POST/PUT/PATCH/DELETE that the user triggers while offline (or
 * that fails with a transient network error) is appended to the
 * `pendingMutations` Dexie table here. The sync driver
 * (`./sync.ts`) replays queued rows in insertion order against the
 * API when the browser regains connectivity.
 *
 * Lifecycle of a single row
 * -------------------------
 *   1. `enqueue()`        → status = "queued"
 *   2. sync driver picks  → status = "in-flight"
 *   3. server returns 2xx → status = "done" (kept until `clear()` purges)
 *   4. server returns 4xx → status = "failed" (terminal — needs human review)
 *   5. server returns 5xx/network → status = "queued" again (with backoff)
 *
 * The split between "failed" (4xx, won't fix itself) and "queued"
 * (transient) is enforced by the sync driver. This module is
 * intentionally a thin wrapper around `db.pendingMutations`: it owns
 * state transitions but no scheduling or network logic.
 */

import { db } from "./db";
import type { PendingMutation, PendingMutationStatus } from "./types";

// ---------------------------------------------------------------------------
// In-memory queue size cache
// ---------------------------------------------------------------------------

/**
 * Cached count of "non-terminal" rows (queued + in-flight + failed).
 *
 * The status bar / `getStatus()` reads this synchronously; we update it
 * on every state-changing call below so the value stays in sync without
 * an extra IndexedDB round-trip on every UI render. The value can drift
 * (e.g. if another tab mutates the table), so consumers that need an
 * authoritative count should call `queueSize()` from `./sync.ts` which
 * hits Dexie directly.
 */
let _cachedQueueSize = 0;

function bump(delta: number): void {
  _cachedQueueSize = Math.max(0, _cachedQueueSize + delta);
}

function reset(): void {
  _cachedQueueSize = 0;
}

/** Internal: refresh the cache from Dexie (used after a bulk operation). */
async function refreshCache(): Promise<void> {
  _cachedQueueSize = await db.pendingMutations
    .where("status")
    .anyOf(["queued", "in-flight", "failed"] as PendingMutationStatus[])
    .count();
}

// ---------------------------------------------------------------------------
// Public API
// ---------------------------------------------------------------------------

/**
 * Append a new write to the queue. The row is created with
 * `status="queued"` and `attempts=0`; the sync driver picks it up on
 * the next pass.
 *
 * @param method HTTP verb to replay (POST, PUT, PATCH, DELETE).
 * @param url    API path the sync driver will prefix with the base URL,
 *               e.g. `/rooms/abc-123`.
 * @param body   JSON-serialisable payload. `null` / `undefined` for DELETE.
 * @returns      The auto-incremented id of the new row. The mutation
 *               hooks use this id to identify the row in subsequent
 *               `onSync` events.
 */
export async function enqueue(
  method: PendingMutation["method"],
  url: string,
  body: unknown,
): Promise<number> {
  if (!url) {
    throw new Error("[offline/queue] enqueue: `url` is required");
  }
  const row: Omit<PendingMutation, "id"> = {
    method,
    url,
    body: body ?? null,
    createdAt: Date.now(),
    attempts: 0,
    lastAttemptAt: null,
    lastError: null,
    status: "queued",
  };
  const id = (await db.pendingMutations.add(row as PendingMutation)) as number;
  bump(+1);
  return id;
}

/**
 * Mark a row as currently being sent to the server. The sync driver
 * calls this immediately before issuing the fetch, so a `pending()`
 * snapshot taken while a sync is in progress won't double-dispatch the
 * same row.
 */
export async function markInFlight(id: number): Promise<void> {
  await db.pendingMutations.update(id, {
    status: "in-flight",
    lastAttemptAt: Date.now(),
  });
}

/**
 * Mark a row as successfully replayed. The row is KEPT in the table so
 * the consumer can audit the sync history; `clear()` is the explicit
 * purge.
 */
export async function markDone(id: number): Promise<void> {
  const row = await db.pendingMutations.get(id);
  await db.pendingMutations.update(id, {
    status: "done",
    lastError: null,
  });
  if (row && row.status !== "done") {
    // The row was previously "non-terminal" (queued or in-flight or
    // failed). It just became terminal-done, so the visible queue
    // shrinks by 1.
    bump(-1);
  }
}

/**
 * Mark a row as terminally failed (4xx, validation error, conflict).
 * The row stays in the table for inspection; the UI may surface a
 * "retry" or "discard" affordance for these. A `failed` row still
 * counts toward the queue size so the status bar can warn the user.
 */
export async function markFailed(id: number, err: unknown): Promise<void> {
  const row = await db.pendingMutations.get(id);
  await db.pendingMutations.update(id, {
    status: "failed",
    lastError: stringifyError(err),
  });
  // If the row was previously "in-flight" (the common transition), the
  // visible queue size is unchanged (failed still counts). No bump.
  // If the row was previously "done" (shouldn't happen, but defensive),
  // it just re-entered the count.
  if (row && row.status === "done") {
    bump(+1);
  }
}

/**
 * Bump the attempt count and store the error, but keep the row in
 * `queued` state so the next sync pass will retry it (exponential
 * backoff lives in the sync driver).
 */
export async function markRetry(id: number, err: unknown): Promise<void> {
  const row = await db.pendingMutations.get(id);
  if (!row) return;
  await db.pendingMutations.update(id, {
    status: "queued",
    attempts: (row.attempts ?? 0) + 1,
    lastError: stringifyError(err),
  });
  // The row was in-flight, now back to queued — no net change.
}

/**
 * Return all rows whose status is one of the active non-terminal states,
 * ordered by insertion time (FIFO replay). The sync driver iterates
 * this list to replay in causal order.
 *
 * Defaults to `["queued", "in-flight"]` which is what the driver
 * needs. Pass an explicit list to inspect failed rows, etc.
 */
export async function pending(
  statuses: readonly PendingMutationStatus[] = ["queued", "in-flight"],
): Promise<PendingMutation[]> {
  return db.pendingMutations
    .orderBy("createdAt")
    .filter((row) => statuses.includes(row.status))
    .toArray();
}

/**
 * Purge all rows in a given set of statuses. Defaults to `"done"`, the
 * only safe default — `clear()` never silently drops queued or failed
 * rows. Pass `["queued", "in-flight", "failed", "done"]` to wipe the
 * entire table.
 *
 * The retention policy is the caller's responsibility. The
 * recommended cadence is to call `clear(["done"])` from a periodic
 * job (e.g. once an hour) and on successful user sign-out.
 */
export async function clear(
  statuses: readonly PendingMutationStatus[] = ["done"],
): Promise<number> {
  if (statuses.length === 0) return 0;
  const removed = await db.pendingMutations.where("status").anyOf([...statuses]).delete();
  await refreshCache();
  // Belt-and-suspenders: the in-memory cache may have drifted if
  // external code mutated the table. Reset forces a clean re-read.
  reset();
  await refreshCache();
  return removed;
}

/**
 * Count rows in a given set of statuses. Defaults to the "visible"
 * statuses (queued + in-flight + failed). Used by the status bar to
 * display the "X modifications en attente" indicator.
 *
 * Note: this hits IndexedDB. For a SYNC snapshot, use
 * `getStatus().queueSize` which reads the in-memory cache, or
 * `queueSize()` from `sync.ts` which delegates here.
 */
export async function count(
  statuses: readonly PendingMutationStatus[] = ["queued", "in-flight", "failed"],
): Promise<number> {
  const value = await db.pendingMutations.where("status").anyOf([...statuses]).count();
  _cachedQueueSize = value;
  return value;
}

/** Read the cached count (sync). Updated by all write paths above. */
export function cachedQueueSize(): number {
  return _cachedQueueSize;
}

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

function stringifyError(err: unknown): string {
  if (err == null) return "unknown error";
  if (err instanceof Error) return err.message;
  if (typeof err === "string") return err;
  try {
    return JSON.stringify(err);
  } catch {
    return Object.prototype.toString.call(err);
  }
}
