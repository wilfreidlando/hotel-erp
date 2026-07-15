/**
 * Background sync driver — replays the write queue against the API.
 *
 * Lifecycle
 * ---------
 *   - `startBackgroundSync()` is called once at app boot (e.g. from a
 *     root layout effect, see `useOfflineInit` in `hooks/`). It
 *     registers `visibilitychange` and `online` listeners that trigger
 *     `processQueue()` whenever the tab becomes visible or the browser
 *     regains connectivity.
 *
 *   - `processQueue()` does the actual work. It pulls queued rows,
 *     replays them in FIFO order via `fetch`, applies the response, and
 *     transitions each row to `done` / `failed` / `queued` (with
 *     backoff) as appropriate. Concurrent invocations are coalesced —
 *     a second call while the first is still running is a no-op.
 *
 *   - `onSync(callback)` subscribes to per-event notifications. The
 *     event shape matches the `SyncEvent` union declared in `./types`:
 *
 *       { type: "start";        queueSize: number }
 *       { type: "end";          ok: number; failed: number }
 *       { type: "item-success"; id: number; method: string; url: string; result: unknown }
 *       { type: "item-failure"; id: number; method: string; url: string; error: string }
 *
 *     The mutation hook (`useOfflineMutation`) uses
 *     `item-success`/`item-failure` to drive a per-mutation UI update.
 *
 *   - `getStatus()` returns a synchronous snapshot of
 *     { online, queueSize, lastSyncAt }.
 *   - `queueSize()` returns the live queue size (async, hits Dexie).
 *
 * Retry strategy
 * --------------
 *   - Max attempts per row: `MAX_ATTEMPTS` (5).
 *   - Backoff schedule (ms): 1_000, 2_000, 4_000, 8_000, 16_000.
 *     The Nth retry waits `BASE_DELAY_MS * 2^(N-1)` ms.
 *   - 4xx responses → `markFailed()` (terminal, no retry). These are
 *     client errors that won't fix themselves.
 *   - 5xx responses and network errors → `markRetry()` (queued again
 *     with attempt count + 1, then re-entered on the next pass after
 *     backoff).
 *   - 2xx responses → `markDone()`.
 */

import { getAuthToken } from "@/lib/api-client";
import { db } from "./db";
import {
  cachedQueueSize,
  count as countQueue,
  markDone,
  markFailed,
  markInFlight,
  markRetry,
  pending,
} from "./queue";
import type { PendingMutation, SyncEvent, SyncStatus } from "./types";

// ---------------------------------------------------------------------------
// Config
// ---------------------------------------------------------------------------

/** Base URL for the API. Mirrors the env var used by `@hotel-erp/api-client`. */
const API_BASE: string =
  process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api/v1";

/** Max attempts (including the initial try) per queued mutation. */
export const MAX_ATTEMPTS = 5;

/** Base delay for exponential backoff, in ms. */
const BASE_DELAY_MS = 1_000;

/** Event name dispatched on `window` after each `processQueue()` pass. */
export const SYNC_EVENT_NAME = "hotel-erp:offline-sync";

// ---------------------------------------------------------------------------
// Public types
// ---------------------------------------------------------------------------

/** Callback invoked for each sync event. */
export type SyncListener = (event: SyncEvent) => void;

export type { SyncEvent, SyncStatus } from "./types";

// ---------------------------------------------------------------------------
// Internal state
// ---------------------------------------------------------------------------

const listeners = new Set<SyncListener>();

/** Guard against overlapping `processQueue()` calls. */
let isRunning = false;

/** Unix ms of the last completed pass. `null` if never run. */
let lastSyncAt: number | null = null;

/** `true` once `startBackgroundSync()` has registered the listeners. */
let backgroundStarted = false;

// ---------------------------------------------------------------------------
// Event bus
// ---------------------------------------------------------------------------

function emit(event: SyncEvent): void {
  // Always notify in-process listeners first (synchronous fan-out).
  for (const listener of listeners) {
    try {
      listener(event);
    } catch (err) {
      // A misbehaving listener must never break the sync driver.
      // eslint-disable-next-line no-console
      console.error("[offline/sync] listener threw:", err);
    }
  }
  // Then mirror to the DOM for cross-layer listeners (the hooks file
  // and any future browser-side code).
  if (typeof window !== "undefined") {
    try {
      window.dispatchEvent(
        new CustomEvent<SyncEvent>(SYNC_EVENT_NAME, { detail: event }),
      );
    } catch {
      // window.dispatchEvent can throw in SSR polyfills; ignore.
    }
  }
}

// ---------------------------------------------------------------------------
// Public API
// ---------------------------------------------------------------------------

/**
 * Subscribe to sync events. Returns an unsubscribe function.
 *
 * @example
 *   const off = onSync((ev) => {
 *     if (ev.type === "end") toast(`Synced ${ev.ok} changes`);
 *   });
 *   // ...
 *   off();
 */
export function onSync(listener: SyncListener): () => void {
  listeners.add(listener);
  return () => {
    listeners.delete(listener);
  };
}

/**
 * Walk the queue once. Replays queued rows in FIFO order, transitions
 * their state, and emits per-item + start/end events.
 *
 * Returns the cumulative `{ ok, failed }` counts for the pass. A
 * "retry" is counted in `failed` only when the max-attempt threshold
 * is reached; transient retries are tracked separately via the
 * `item-failure` event for observability but are NOT included in
 * `{ ok, failed }` (a row that retried successfully later still
 * counts as `ok`).
 *
 * Concurrent calls are coalesced: if a pass is already running, the
 * second call returns the result of the first.
 */
export async function processQueue(): Promise<{ ok: number; failed: number }> {
  if (isRunning) {
    return waitForCurrentPass();
  }
  isRunning = true;
  const counts = { ok: 0, failed: 0 };

  // Emit a "start" event with the queue size at the moment we begin.
  // The status hook uses this to render an immediate "syncing…" hint.
  const startQueueSize = cachedQueueSize();
  emit({ type: "start", queueSize: startQueueSize });

  try {
    const rows = await pending();
    for (const row of rows) {
      // Defensive: skip rows with no id (shouldn't happen — Dexie
      // auto-incs on insert — but TypeScript marks the field optional
      // at the storage layer).
      if (row.id == null) continue;
      const result = await replayOne(row);
      if (result.outcome === "ok") counts.ok += 1;
      else if (result.outcome === "failed") counts.failed += 1;
      // "retry" is intentionally NOT counted here — see JSDoc above.
    }
    lastSyncAt = Date.now();
  } finally {
    isRunning = false;
    emit({ type: "end", ok: counts.ok, failed: counts.failed });
    resolveWaiters(counts);
  }

  return counts;
}

/**
 * Register the global `visibilitychange` + `online` listeners.
 * Idempotent: a second call is a no-op.
 *
 * Typically called once at app boot from a root layout effect.
 */
export function startBackgroundSync(): void {
  if (backgroundStarted || typeof window === "undefined") return;
  backgroundStarted = true;

  const trigger = (): void => {
    // Fire-and-forget: errors inside `processQueue` are handled
    // internally and surfaced via the event bus. We do not await here
    // so the listener stays cheap and non-blocking.
    void processQueue();
  };

  window.addEventListener("online", trigger);
  document.addEventListener("visibilitychange", () => {
    if (document.visibilityState === "visible") trigger();
  });

  // First pass shortly after boot, so any leftover queue from a
  // previous session is drained even if the user never backgrounds
  // the tab. setTimeout (not queueMicrotask) so we don't compete
  // with React's initial render for IndexedDB transactions.
  window.setTimeout(trigger, 1_000);
}

/**
 * Snapshot of the current sync state. Synchronous (uses the in-memory
 * queue-size cache). The `useOfflineStatus` hook calls this on every
 * render — keeping it sync avoids a render-time Promise.
 */
export function getStatus(): SyncStatus {
  return {
    online: typeof navigator === "undefined" ? true : navigator.onLine,
    queueSize: cachedQueueSize(),
    lastSyncAt,
  };
}

/**
 * Authoritative async queue size. The `useOfflineStatus` hook calls
 * this on mount and after each `end` sync event to repair any drift
 * in the in-memory cache.
 */
export async function queueSize(): Promise<number> {
  return countQueue();
}

// ---------------------------------------------------------------------------
// Internals
// ---------------------------------------------------------------------------

type ReplayOutcome = "ok" | "failed" | "retry";

interface ReplayResult {
  outcome: ReplayOutcome;
}

async function replayOne(row: PendingMutation): Promise<ReplayResult> {
  if (row.id == null) return { outcome: "failed" };
  await markInFlight(row.id);

  let res: Response;
  try {
    res = await sendRequest(row);
  } catch (err) {
    return handleTransientError(row, err);
  }

  // Parse body once, regardless of status — needed for the 4xx branch.
  const body = await safeJson(res);

  if (res.ok) {
    await markDone(row.id);
    // If this row was a mutation against a room, clear its `dirty`
    // flag so the UI stops showing "pending" badges. Best-effort.
    await clearRoomDirtyForMutation(row);
    emit({
      type: "item-success",
      id: row.id,
      method: row.method,
      url: row.url,
      result: body,
    });
    return { outcome: "ok" };
  }

  if (res.status >= 400 && res.status < 500) {
    // Client error — won't fix itself by retrying. Terminal failure.
    await markFailed(row.id, new Error(`HTTP ${res.status}`));
    emit({
      type: "item-failure",
      id: row.id,
      method: row.method,
      url: row.url,
      error: `HTTP ${res.status}`,
    });
    return { outcome: "failed" };
  }

  // 5xx / 5xx-class — retry.
  return handleTransientError(row, new Error(`HTTP ${res.status}`));
}

function sendRequest(row: PendingMutation): Promise<Response> {
  const url = buildUrl(row.url);
  const token = getAuthToken();
  const headers: Record<string, string> = {
    "Content-Type": "application/json",
    Accept: "application/json",
  };
  if (token) headers.Authorization = `Bearer ${token}`;

  const init: RequestInit = {
    method: row.method,
    headers,
  };
  if (row.method !== "DELETE" && row.body != null) {
    init.body = JSON.stringify(row.body);
  }

  return fetch(url, init);
}

function buildUrl(path: string): string {
  if (/^https?:\/\//i.test(path)) return path; // already absolute
  const base = API_BASE.replace(/\/$/, "");
  const tail = path.startsWith("/") ? path : `/${path}`;
  return `${base}${tail}`;
}

async function handleTransientError(
  row: PendingMutation,
  err: unknown,
): Promise<ReplayResult> {
  if (row.id == null) return { outcome: "failed" };
  const error = stringifyError(err);

  // Have we exhausted our retry budget?
  if ((row.attempts ?? 0) + 1 >= MAX_ATTEMPTS) {
    await markFailed(row.id, err);
    emit({
      type: "item-failure",
      id: row.id,
      method: row.method,
      url: row.url,
      error,
    });
    return { outcome: "failed" };
  }

  // Sleep for the backoff window BEFORE marking the row as queued
  // again. This way another sync pass triggered while we sleep won't
  // pick the row up before its backoff has elapsed.
  const delay = backoffDelayMs(row.attempts ?? 0);
  await sleep(delay);

  await markRetry(row.id, err);
  emit({
    type: "item-failure",
    id: row.id,
    method: row.method,
    url: row.url,
    error,
  });
  return { outcome: "retry" };
}

/** Exponential backoff: BASE * 2^attempt. attempt 0 → 1s, 1 → 2s, 2 → 4s, … */
function backoffDelayMs(attemptsSoFar: number): number {
  const exp = Math.min(attemptsSoFar, MAX_ATTEMPTS - 1);
  return BASE_DELAY_MS * Math.pow(2, exp);
}

async function safeJson(res: Response): Promise<unknown> {
  try {
    return await res.json();
  } catch {
    return null;
  }
}

function sleep(ms: number): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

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

/**
 * If a mutation targets a known room resource, clear that room's
 * `dirty` flag so the UI's pending badge disappears. Best-effort:
 * if the row doesn't exist in the local cache (e.g. the mutation
 * created it), we silently no-op.
 */
async function clearRoomDirtyForMutation(row: PendingMutation): Promise<void> {
  // Match paths like `/rooms/<id>`. PATCH/PUT against this path is
  // what the room-mutation hook uses; POSTs to `/rooms` create a row
  // that doesn't exist locally yet (the API returns the new id).
  const m = /^\/rooms\/([a-zA-Z0-9-]+)$/.exec(row.url);
  if (!m) return;
  const id = m[1];
  if (!id) return;
  const existing = await db.rooms.get(id);
  if (existing) {
    await db.rooms.update(id, { dirty: false });
  }
}

// ---------------------------------------------------------------------------
// Coalescing helpers
// ---------------------------------------------------------------------------

let pendingWaiters: Array<(v: { ok: number; failed: number }) => void> = [];

function waitForCurrentPass(): Promise<{ ok: number; failed: number }> {
  return new Promise((resolve) => {
    pendingWaiters.push(resolve);
  });
}

function resolveWaiters(counts: { ok: number; failed: number }): void {
  const waiters = pendingWaiters;
  pendingWaiters = [];
  for (const w of waiters) w(counts);
}
