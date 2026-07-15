"use client";

/**
 * useOfflineMutation — offline-aware write hook.
 *
 * Wraps a single `fetch` call with the offline write queue:
 *
 *   - **Online + success** → return the network result, fire `onSuccess`.
 *   - **Online + network error** → enqueue the call (the background
 *     sync will replay it) and immediately fire `onSuccess` with the
 *     optimistic value so the UI shows the queued state.
 *   - **Offline** → enqueue immediately, fire `onSuccess` with the
 *     optimistic value.
 *
 * On background sync replay success, the hook fires `onSuccess`
 * again with the replayed result so the UI can swap the optimistic
 * placeholder for the canonical server state.
 *
 * `isQueued` is `true` when the call was enqueued (offline or
 * online-but-errored). It is reset to `false` when the queued
 * mutation is replayed successfully.
 *
 * The `optimisticUpdate` callback receives the input and returns
 * the value the UI should display while the call is queued. It also
 * receives a small `cache` helper for the rooms table so the
 * consumer can reflect the change locally (e.g. add a "pending"
 * badge to a room).
 */

import { useCallback, useEffect, useRef, useState } from "react";
import { enqueue } from "@/lib/offline/queue";
import { onSync } from "@/lib/offline/sync";
import { markRoomDirty, upsertRoom } from "@/lib/offline/rooms";
import { getAuthToken } from "@/lib/api-client";
import type { CachedRoom } from "@/lib/offline/types";

export type OfflineHttpMethod = "POST" | "PATCH" | "PUT" | "DELETE";

/** Helpers exposed to `optimisticUpdate` so the consumer can patch the
 *  local cache without re-importing `lib/offline/rooms`. */
export interface OptimisticCache {
  upsertRoom: (room: CachedRoom) => Promise<void>;
  markRoomDirty: (id: string) => Promise<void>;
}

export interface UseOfflineMutationOptions<TInput, TResult> {
  onSuccess?: (result: TResult, input: TInput) => void;
  onError?: (error: Error, input: TInput) => void;
  /**
   * Called when the mutation is enqueued. Should return the value the
   * UI should display optimistically. The second argument is a tiny
   * `cache` helper that lets the consumer patch the Dexie `rooms`
   * table (e.g. flip a status flag) before the network eventually
   * confirms the change.
   */
  optimisticUpdate?: (input: TInput, cache: OptimisticCache) => TResult | undefined;
}

export interface UseOfflineMutationResult<TInput, TResult> {
  mutate: (input: TInput) => Promise<TResult | undefined>;
  isPending: boolean;
  isQueued: boolean;
  error: Error | null;
  data: TResult | undefined;
}

interface QueuedHandle<TInput, TResult> {
  id: number;
  input: TInput;
  optimistic: TResult | undefined;
}

const cache: OptimisticCache = {
  upsertRoom,
  markRoomDirty,
};

function isNetworkError(err: unknown): boolean {
  if (!(err instanceof Error)) return false;
  // TypeError is what `fetch` throws on connectivity problems.
  return err.name === "TypeError" || /network|fetch/i.test(err.message);
}

async function performRequest<TInput, TResult>(
  url: string,
  method: OfflineHttpMethod,
  input: TInput,
): Promise<TResult> {
  const headers: Record<string, string> = {
    "Content-Type": "application/json",
    Accept: "application/json",
  };
  const token = getAuthToken();
  if (token) headers.Authorization = `Bearer ${token}`;

  const init: RequestInit = { method, headers };
  if (method !== "DELETE" && input !== undefined) {
    init.body = JSON.stringify(input);
  }

  const res = await fetch(url, init);
  if (!res.ok) {
    const body = await res.json().catch(() => null);
    const err = new Error(
      (body as { errors?: Array<{ message?: string }> } | null)?.errors?.[0]?.message ??
        `HTTP ${res.status}`,
    );
    (err as Error & { status?: number }).status = res.status;
    throw err;
  }
  // 204 / empty body
  if (res.status === 204) return undefined as TResult;
  const contentType = res.headers.get("content-type") ?? "";
  if (contentType.includes("application/json")) {
    return (await res.json()) as TResult;
  }
  return (await res.text()) as unknown as TResult;
}

export function useOfflineMutation<TInput, TResult>(
  url: string,
  method: OfflineHttpMethod,
  options?: UseOfflineMutationOptions<TInput, TResult>,
): UseOfflineMutationResult<TInput, TResult> {
  const [isPending, setIsPending] = useState(false);
  const [isQueued, setIsQueued] = useState(false);
  const [error, setError] = useState<Error | null>(null);
  const [data, setData] = useState<TResult | undefined>(undefined);

  // Track the most recently enqueued mutation so the sync subscription
  // can fire `onSuccess` when the queue replays it.
  const queuedRef = useRef<QueuedHandle<TInput, TResult> | null>(null);

  useEffect(() => {
    const unsubscribe = onSync((event) => {
      const queued = queuedRef.current;
      if (!queued) return;
      if (event.type === "item-success" && event.id === queued.id) {
        const replayed = event.result as TResult;
        setData(replayed);
        setIsQueued(false);
        setError(null);
        setIsPending(false);
        options?.onSuccess?.(replayed, queued.input);
        queuedRef.current = null;
      } else if (event.type === "item-failure" && event.id === queued.id) {
        setError(new Error(event.error));
        setIsQueued(false);
        setIsPending(false);
        options?.onError?.(new Error(event.error), queued.input);
        queuedRef.current = null;
      }
    });
    return unsubscribe;
  }, [options]);

  const mutate = useCallback(
    async (input: TInput): Promise<TResult | undefined> => {
      setError(null);

      // Pre-compute the optimistic value once so the same shape is
      // returned to the caller and to the eventual sync callback.
      const optimistic = options?.optimisticUpdate?.(input, cache);

      if (typeof navigator !== "undefined" && !navigator.onLine) {
        // Offline → enqueue immediately.
        const id = await enqueue(method, url, input);
        queuedRef.current = { id, input, optimistic };
        setIsQueued(true);
        if (optimistic !== undefined) setData(optimistic);
        // The spec calls this an "enqueue UX success" — the user
        // sees the queued state immediately.
        options?.onSuccess?.(optimistic as TResult, input);
        return optimistic;
      }

      // Online → try the network call.
      setIsPending(true);
      try {
        const result = await performRequest<TInput, TResult>(url, method, input);
        setData(result);
        setIsPending(false);
        options?.onSuccess?.(result, input);
        return result;
      } catch (err) {
        const wrapped = err instanceof Error ? err : new Error(String(err));
        // Only enqueue on network-shaped errors. API errors (4xx/5xx
        // with a JSON body) should surface to the user as a regular
        // failure rather than be silently retried later.
        if (isNetworkError(wrapped)) {
          const id = await enqueue(method, url, input);
          queuedRef.current = { id, input, optimistic };
          setIsQueued(true);
          if (optimistic !== undefined) setData(optimistic);
          setIsPending(false);
          options?.onSuccess?.(optimistic as TResult, input);
          return optimistic;
        }
        setError(wrapped);
        setIsPending(false);
        options?.onError?.(wrapped, input);
        return undefined;
      }
    },
    [url, method, options],
  );

  return { mutate, isPending, isQueued, error, data };
}
