"use client";

/**
 * useOfflineCache — offline-aware read hook.
 *
 * Wraps TanStack Query's `useQuery` with a Dexie-first read path:
 *
 *   1. On mount, if `options.roomsTable` is `true`, read the rooms
 *      table from Dexie and surface that data immediately.
 *   2. Always trigger the network `fetcher` in the background.
 *   3. When the network succeeds, write through to the Dexie cache
 *      (when `roomsTable` is true).
 *
 * Returns:
 *   - `data`: the freshest value (network > cache).
 *   - `isLoading`: true while no value is available yet.
 *   - `isFromCache`: true when the value is being shown from Dexie and
 *     the network call has not yet completed. The consumer can use
 *     this to show a "cached" indicator.
 *   - `refresh`: invalidate the query (and re-read Dexie if relevant).
 *
 * The hook subscribes to `onSync` so the Dexie-backed value is
 * refreshed after a background sync drains the queue.
 */

import { useCallback, useEffect, useState } from "react";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { cacheRoomsFromApi, listRooms } from "@/lib/offline/rooms";
import { onSync } from "@/lib/offline/sync";
import type { CachedRoom } from "@/lib/offline/types";

export interface UseOfflineCacheOptions {
  /** Forwarded to `useQuery` — controls how long the network value is considered fresh. */
  staleTime?: number;
  /** When `true`, the hook reads/writes the Dexie `rooms` table. */
  roomsTable?: boolean;
}

export interface UseOfflineCacheResult<T> {
  data: T | undefined;
  isLoading: boolean;
  isFromCache: boolean;
  refresh: () => void;
}

const DEFAULT_CACHE_STATE: { checked: boolean; value: undefined } = { checked: true, value: undefined };

export function useOfflineCache<T>(
  key: string,
  fetcher: () => Promise<T>,
  options?: UseOfflineCacheOptions,
): UseOfflineCacheResult<T> {
  const qc = useQueryClient();
  const useRoomCache = options?.roomsTable === true;

  const [cachedData, setCachedData] = useState<T | undefined>(DEFAULT_CACHE_STATE.value);
  const [cacheChecked, setCacheChecked] = useState<boolean>(!useRoomCache);

  const query = useQuery<T>({
    queryKey: [key],
    queryFn: fetcher,
    staleTime: options?.staleTime,
  });

  // Read Dexie on mount (only when the rooms table is the cache).
  useEffect(() => {
    if (!useRoomCache) {
      setCacheChecked(true);
      return;
    }
    let cancelled = false;
    setCacheChecked(false);
    listRooms()
      .then((rooms) => {
        if (cancelled) return;
        setCachedData(rooms as unknown as T);
        setCacheChecked(true);
      })
      .catch(() => {
        if (cancelled) return;
        setCacheChecked(true);
      });
    return () => {
      cancelled = true;
    };
  }, [useRoomCache]);

  // Write through to Dexie when the network fetcher succeeds.
  useEffect(() => {
    if (!useRoomCache) return;
    const value = query.data;
    if (value === undefined || value === null) return;
    if (!Array.isArray(value)) return;
    void cacheRoomsFromApi(value as unknown as CachedRoom[]).catch(() => {
      // Best-effort write-through; failure here does not break the read path.
    });
  }, [query.data, useRoomCache]);

  // Re-read Dexie after a background sync completes so the cached
  // value reflects the freshly-replayed mutations.
  useEffect(() => {
    if (!useRoomCache) return;
    const unsubscribe = onSync((event) => {
      if (event.type !== "end") return;
      void listRooms()
        .then((rooms) => setCachedData(rooms as unknown as T))
        .catch(() => {
          // ignore — best effort refresh
        });
    });
    return unsubscribe;
  }, [useRoomCache]);

  const refresh = useCallback(() => {
    void qc.invalidateQueries({ queryKey: [key] });
    if (useRoomCache) {
      void listRooms()
        .then((rooms) => setCachedData(rooms as unknown as T))
        .catch(() => {
          // ignore
        });
    }
  }, [qc, key, useRoomCache]);

  const isFromCache = useRoomCache && cacheChecked && cachedData !== undefined && query.data === undefined;
  const data = (query.data ?? cachedData) as T | undefined;
  const isLoading = !cacheChecked || (query.isLoading && data === undefined);

  return { data, isLoading, isFromCache, refresh };
}
