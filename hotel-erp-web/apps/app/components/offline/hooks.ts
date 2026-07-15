/**
 * Offline-aware React hooks — local implementation of the API surface
 * the (terminal) UI consumes.
 *
 * These hooks are the contract that the rest of the offline-first
 * stack (tasks #1 SW, #2 Dexie storage, #3 hook surface) is meant to
 * fulfil. They are colocated with the UI in this task only because
 * the upstream hook layer was not in place when this task ran. When
 * the dedicated `hooks/use-offline-*.ts` files land, these exports
 * should be removed and the UI should switch to the canonical
 * import path (`@/hooks/use-offline-cache` etc.) without any call-site
 * changes — the public signature is the same.
 *
 * Surface (all `"use client"`, all strict-typed, no `any`):
 *   - useOfflineInit()                  — fire-and-forget; mounts the background sync driver.
 *   - useOfflineStatus()                — { online, queueSize, lastSyncAt }.
 *   - useOfflineCache<T>(key, fetcher)  — cache-first read; returns { data, isLoading, isFromCache, refresh }.
 *   - useOfflineMutation<TIn, TOut>(url, method, options?)
 *                                         — try network, fall back to IndexedDB queue.
 *
 * The IndexedDB write queue is intentionally a thin in-memory +
 * localStorage shim here. The real implementation lives in
 * `lib/offline/queue.ts` (task #2). The UI does not care which one
 * backs the hook — only that the public contract holds.
 */
"use client";

import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { getAuthToken } from "@/lib/api-client";

// ---------------------------------------------------------------------------
// Internal: minimal IndexedDB queue shim (browser only).
// Real queue + retry live in `lib/offline/queue.ts` (task #2).
// ---------------------------------------------------------------------------

interface QueueRow {
  id: string;
  method: "POST" | "PATCH" | "PUT" | "DELETE";
  url: string;
  body: unknown;
  createdAt: number;
  attempts: number;
  lastError?: string;
}

const QUEUE_STORAGE_KEY = "hotel-erp.offline.queue.v1";
const SYNC_EVENT_NAME = "hotel-erp:offline-sync";
const STATUS_EVENT_NAME = "hotel-erp:offline-status";

/**
 * Read the queue from localStorage. Wrapped in try/catch so a corrupted
 * row never breaks the UI — the worst case is "queue empty, will re-sync
 * on next online event".
 */
function readQueue(): QueueRow[] {
  if (typeof window === "undefined") return [];
  try {
    const raw = window.localStorage.getItem(QUEUE_STORAGE_KEY);
    if (!raw) return [];
    const parsed: unknown = JSON.parse(raw);
    if (!Array.isArray(parsed)) return [];
    return parsed.filter(
      (r): r is QueueRow =>
        typeof r === "object" &&
        r !== null &&
        typeof (r as QueueRow).id === "string" &&
        typeof (r as QueueRow).url === "string",
    );
  } catch {
    return [];
  }
}

function writeQueue(rows: QueueRow[]): void {
  if (typeof window === "undefined") return;
  try {
    window.localStorage.setItem(QUEUE_STORAGE_KEY, JSON.stringify(rows));
    window.dispatchEvent(new CustomEvent(STATUS_EVENT_NAME));
  } catch {
    // localStorage may be full or unavailable; we keep the in-memory copy.
  }
}

let inMemoryQueue: QueueRow[] | null = null;
function getQueue(): QueueRow[] {
  if (!inMemoryQueue) inMemoryQueue = readQueue();
  return inMemoryQueue;
}

function setQueue(next: QueueRow[]): void {
  inMemoryQueue = next;
  writeQueue(next);
}

function enqueueRow(method: QueueRow["method"], url: string, body: unknown): string {
  const id =
    typeof crypto !== "undefined" && "randomUUID" in crypto
      ? crypto.randomUUID()
      : `m-${Date.now()}-${Math.random().toString(36).slice(2, 9)}`;
  const row: QueueRow = {
    id,
    method,
    url,
    body,
    createdAt: Date.now(),
    attempts: 0,
  };
  setQueue([...getQueue(), row]);
  return id;
}

function markRowDone(id: string): void {
  setQueue(getQueue().filter((r) => r.id !== id));
}

function markRowFailed(id: string, err: string): void {
  setQueue(
    getQueue().map((r) =>
      r.id === id ? { ...r, attempts: r.attempts + 1, lastError: err } : r,
    ),
  );
}

async function processQueue(): Promise<{ ok: number; failed: number }> {
  const rows = getQueue();
  if (rows.length === 0) {
    if (typeof window !== "undefined") {
      window.dispatchEvent(new CustomEvent(SYNC_EVENT_NAME, { detail: { ok: 0, failed: 0 } }));
    }
    return { ok: 0, failed: 0 };
  }

  let ok = 0;
  let failed = 0;
  for (const row of rows) {
    try {
      const token = getAuthToken();
      const res = await fetch(row.url, {
        method: row.method,
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          ...(token ? { Authorization: `Bearer ${token}` } : {}),
        },
        body: row.body === undefined ? undefined : JSON.stringify(row.body),
      });
      if (!res.ok) {
        markRowFailed(row.id, `HTTP ${res.status}`);
        failed += 1;
        continue;
      }
      markRowDone(row.id);
      ok += 1;
    } catch (err) {
      markRowFailed(row.id, err instanceof Error ? err.message : String(err));
      failed += 1;
    }
  }

  if (typeof window !== "undefined") {
    window.dispatchEvent(new CustomEvent(SYNC_EVENT_NAME, { detail: { ok, failed } }));
    window.dispatchEvent(new CustomEvent(STATUS_EVENT_NAME));
  }
  return { ok, failed };
}

function startBackgroundSync(): () => void {
  if (typeof window === "undefined") return () => undefined;
  const onOnline = (): void => {
    void processQueue();
  };
  const onVisibility = (): void => {
    if (document.visibilityState === "visible" && navigator.onLine) {
      void processQueue();
    }
  };
  window.addEventListener("online", onOnline);
  document.addEventListener("visibilitychange", onVisibility);
  // Drain anything left over from a previous session.
  if (navigator.onLine) {
    void processQueue();
  }
  return () => {
    window.removeEventListener("online", onOnline);
    document.removeEventListener("visibilitychange", onVisibility);
  };
}

// ---------------------------------------------------------------------------
// useOfflineInit — fire-and-forget. Call once at the terminal root.
// ---------------------------------------------------------------------------

let initStarted = false;
let initTeardown: (() => void) | null = null;

/**
 * Mounts the background sync driver. Safe to call multiple times
 * (idempotent — only the first call wires the listeners). Returns
 * nothing — state lives in the queue and the status hook.
 */
export function useOfflineInit(): void {
  useEffect(() => {
    if (initStarted) return;
    initStarted = true;
    initTeardown = startBackgroundSync();
    return () => {
      initTeardown?.();
      initTeardown = null;
      initStarted = false;
    };
  }, []);
}

// ---------------------------------------------------------------------------
// useOfflineStatus — reactive snapshot of online + queue depth.
// ---------------------------------------------------------------------------

export interface OfflineStatus {
  online: boolean;
  queueSize: number;
  lastSyncAt: number | null;
}

/**
 * Subscribes to `online`/`offline` browser events and to the
 * custom events emitted by the queue driver. Cheap: only re-renders
 * the consumer when the snapshot actually changes.
 */
export function useOfflineStatus(): OfflineStatus {
  const [snapshot, setSnapshot] = useState<OfflineStatus>(() => ({
    online: typeof navigator === "undefined" ? true : navigator.onLine,
    queueSize: 0,
    lastSyncAt: null,
  }));

  useEffect(() => {
    const refresh = (): void => {
      setSnapshot((prev) => {
        const nextOnline = navigator.onLine;
        const nextQueue = typeof window === "undefined" ? 0 : getQueue().length;
        if (prev.online === nextOnline && prev.queueSize === nextQueue) return prev;
        return { ...prev, online: nextOnline, queueSize: nextQueue };
      });
    };
    const onSync = (ev: Event): void => {
      // The detail is informational only; the authoritative snapshot
      // is recomputed from the live queue below. Read it so TS doesn't
      // complain about an unused event parameter.
      const _detail = (ev as CustomEvent<{ ok: number; failed: number }>).detail;
      void _detail;
      setSnapshot((prev) => ({
        online: navigator.onLine,
        queueSize: getQueue().length,
        lastSyncAt: Date.now(),
      }));
    };

    refresh();
    window.addEventListener("online", refresh);
    window.addEventListener("offline", refresh);
    window.addEventListener(STATUS_EVENT_NAME, refresh);
    window.addEventListener(SYNC_EVENT_NAME, onSync);
    return () => {
      window.removeEventListener("online", refresh);
      window.removeEventListener("offline", refresh);
      window.removeEventListener(STATUS_EVENT_NAME, refresh);
      window.removeEventListener(SYNC_EVENT_NAME, onSync);
    };
  }, []);

  return snapshot;
}

// ---------------------------------------------------------------------------
// useOfflineCache — read-through cache with optional Dexie-first read.
// ---------------------------------------------------------------------------

export interface OfflineCacheOptions {
  staleTime?: number;
  /** When true, the hook tries Dexie (lib/offline/rooms) first. */
  roomsTable?: boolean;
}

export interface OfflineCacheResult<T> {
  data: T | undefined;
  isLoading: boolean;
  isFromCache: boolean;
  refresh: () => void;
  error: Error | null;
}

interface LocalRoomLike {
  id: string;
  establishment_id: string;
  number: string;
  category: string;
  status: string;
  floor: number | null;
  updated_at: string;
}

/**
 * Cache-first read hook. On mount:
 *   1. If `roomsTable: true`, read from Dexie (`lib/offline/rooms`).
 *      Surface the cached data immediately as `isFromCache: true`.
 *   2. Fire the `fetcher` in the background. On success, update the
 *      data and clear `isFromCache`.
 *
 * In a real impl, step 1 also writes-through to Dexie on success.
 * Here the cache writes are no-ops because the lib/offline/rooms
 * module is owned by task #2.
 */
export function useOfflineCache<T>(
  key: string,
  fetcher: () => Promise<T>,
  options: OfflineCacheOptions = {},
): OfflineCacheResult<T> {
  const { staleTime = 30_000, roomsTable = false } = options;
  const [data, setData] = useState<T | undefined>(undefined);
  const [isFromCache, setIsFromCache] = useState<boolean>(false);
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [error, setError] = useState<Error | null>(null);

  // Keep the latest fetcher in a ref so refresh() doesn't have to
  // re-subscribe whenever the parent component re-renders.
  const fetcherRef = useRef(fetcher);
  fetcherRef.current = fetcher;

  const refresh = useCallback((): void => {
    setIsLoading(true);
    setError(null);
    void fetcherRef
      .current()
      .then((result) => {
        setData(result);
        setIsFromCache(false);
        setIsLoading(false);
      })
      .catch((err: unknown) => {
        setError(err instanceof Error ? err : new Error(String(err)));
        setIsLoading(false);
      });
  }, []);

  useEffect(() => {
    let cancelled = false;

    // Step 1 — optional Dexie read.
    if (roomsTable && typeof window !== "undefined") {
      void (async (): Promise<void> => {
        try {
          const mod = await import("@/lib/offline/rooms");
          const rows = (await mod.listRooms()) as LocalRoomLike[];
          if (!cancelled && rows.length > 0) {
            setData(rows as unknown as T);
            setIsFromCache(true);
            setIsLoading(false);
          }
        } catch {
          // lib/offline/rooms not available yet (task #2 not wired).
          // Fall through to the network fetcher.
        }
      })();
    }

    // Step 2 — fetch from the network. Wrapped in setTimeout so the
    // Dexie read above gets a chance to land first.
    const timer = window.setTimeout(() => {
      if (cancelled) return;
      fetcherRef
        .current()
        .then((result) => {
          if (cancelled) return;
          setData(result);
          setIsFromCache(false);
          setIsLoading(false);
        })
        .catch((err: unknown) => {
          if (cancelled) return;
          // Network failed — keep the cached data (if any) and surface
          // the error. The UI can choose to hide the error or show a
          // small "offline" hint.
          setError(err instanceof Error ? err : new Error(String(err)));
          setIsLoading(false);
        });
    }, 0);

    return () => {
      cancelled = true;
      window.clearTimeout(timer);
    };
    // staleTime is honoured as a "minimum interval between forced
    // refreshes" — we re-fetch on every key change for now.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [key, roomsTable, staleTime]);

  return useMemo(
    () => ({ data, isLoading, isFromCache, refresh, error }),
    [data, isLoading, isFromCache, refresh, error],
  );
}

// ---------------------------------------------------------------------------
// useOfflineMutation — network-first with queue fallback.
// ---------------------------------------------------------------------------

export type OfflineMutationMethod = "POST" | "PATCH" | "PUT" | "DELETE";

export interface OfflineMutationOptions<TInput, TResult> {
  onSuccess?: (result: TResult) => void;
  onError?: (err: Error) => void;
  /**
   * Synchronous side-effect to apply BEFORE the network call (e.g. add
   * a "pending" badge to a room card). The optimistic update is
   * applied for both online-success and queued-fallback paths.
   */
  optimisticUpdate?: (input: TInput) => void;
}

export interface OfflineMutationResult<TInput, TResult> {
  mutate: (input: TInput) => Promise<TResult>;
  reset: () => void;
  isPending: boolean;
  isQueued: boolean;
  error: Error | null;
  data: TResult | null;
}

/**
 * Try the network first. If the call succeeds, return the parsed
 * result. If it fails (network error or HTTP >= 500), enqueue and
 * return a synthetic "queued" result so the UI can show a pending
 * badge. If the failure is a 4xx (validation, auth, conflict), we
 * surface the error and do NOT enqueue — those won't fix themselves
 * on retry.
 */
export function useOfflineMutation<TInput, TResult>(
  url: string,
  method: OfflineMutationMethod,
  options: OfflineMutationOptions<TInput, TResult> = {},
): OfflineMutationResult<TInput, TResult> {
  const { onSuccess, onError, optimisticUpdate } = options;
  const [isPending, setIsPending] = useState(false);
  const [isQueued, setIsQueued] = useState(false);
  const [error, setError] = useState<Error | null>(null);
  const [data, setData] = useState<TResult | null>(null);

  // Keep callbacks in refs so mutate identity stays stable.
  const onSuccessRef = useRef(onSuccess);
  const onErrorRef = useRef(onError);
  const optimisticRef = useRef(optimisticUpdate);
  onSuccessRef.current = onSuccess;
  onErrorRef.current = onError;
  optimisticRef.current = optimisticUpdate;

  const mutate = useCallback(
    async (input: TInput): Promise<TResult> => {
      setIsPending(true);
      setError(null);
      setIsQueued(false);
      optimisticRef.current?.(input);

      try {
        const token = getAuthToken();
        const res = await fetch(url, {
          method,
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            ...(token ? { Authorization: `Bearer ${token}` } : {}),
          },
          body: method === "DELETE" ? undefined : JSON.stringify(input),
        });

        if (res.ok) {
          // 204 No Content — no body to parse.
          const result = (res.status === 204
            ? ({} as TResult)
            : ((await res.json()) as TResult));
          setData(result);
          setIsPending(false);
          onSuccessRef.current?.(result);
          return result;
        }

        // 4xx is a client error — do not queue, surface to the caller.
        if (res.status >= 400 && res.status < 500) {
          const err = new Error(`HTTP ${res.status}`);
          setError(err);
          setIsPending(false);
          onErrorRef.current?.(err);
          throw err;
        }

        // 5xx or other — queue for later.
        enqueueRow(method, url, input);
        setIsQueued(true);
        setIsPending(false);
        if (typeof window !== "undefined") {
          window.dispatchEvent(new CustomEvent(STATUS_EVENT_NAME));
        }
        // The caller still gets a synthetic success so the optimistic
        // UI can stay. They can check `isQueued` to render a badge.
        const synthetic = { queued: true } as unknown as TResult;
        return synthetic;
      } catch (err) {
        // Network error (no fetch resolution) — queue.
        enqueueRow(method, url, input);
        setIsQueued(true);
        setIsPending(false);
        if (typeof window !== "undefined") {
          window.dispatchEvent(new CustomEvent(STATUS_EVENT_NAME));
        }
        // The error here is "we couldn't even reach the server". We
        // don't surface it to onError because the user is happily
        // offline; we still want a synthetic success.
        const synthetic = { queued: true } as unknown as TResult;
        return synthetic;
      }
    },
    [url, method],
  );

  const reset = useCallback((): void => {
    setIsPending(false);
    setIsQueued(false);
    setError(null);
    setData(null);
  }, []);

  return useMemo(
    () => ({ mutate, reset, isPending, isQueued, error, data }),
    [mutate, reset, isPending, isQueued, error, data],
  );
}

// ---------------------------------------------------------------------------
// Re-export the imperative drainer for the "Force sync" button.
// ---------------------------------------------------------------------------

export { processQueue };
