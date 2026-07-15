"use client";

/**
 * useOfflineStatus — reactive network + queue status.
 *
 * Returns `{ online, queueSize, lastSyncAt }`. The hook subscribes
 * to:
 *   - the browser `online` / `offline` events, and
 *   - the `end` event emitted by `processQueue` (via `onSync`).
 *
 * The component re-renders whenever any of those values change.
 */

import { useEffect, useState } from "react";
import { getStatus, onSync, queueSize } from "@/lib/offline/sync";

export interface UseOfflineStatusResult {
  online: boolean;
  queueSize: number;
  lastSyncAt: number | null;
}

function readStatus(): UseOfflineStatusResult {
  return getStatus();
}

async function readQueueSize(): Promise<number> {
  return queueSize();
}

export function useOfflineStatus(): UseOfflineStatusResult {
  // `online` defaults to `true` in non-browser environments so SSR
  // renders a non-degraded state. The effect below re-reads on mount.
  const [status, setStatus] = useState<UseOfflineStatusResult>(() => readStatus());

  useEffect(() => {
    if (typeof window === "undefined") return;

    // Sync once on mount in case the initial render happened before
    // Dexie had a chance to load.
    setStatus(readStatus());
    void readQueueSize().then((size) => {
      setStatus((prev) => ({ ...prev, queueSize: size }));
    });

    const handleOnline = (): void => {
      setStatus((prev) => ({ ...prev, online: true }));
    };
    const handleOffline = (): void => {
      setStatus((prev) => ({ ...prev, online: false }));
    };
    window.addEventListener("online", handleOnline);
    window.addEventListener("offline", handleOffline);

    const unsubscribeSync = onSync((event) => {
      if (event.type === "end") {
        setStatus((prev) => ({
          online: prev.online,
          queueSize: Math.max(0, prev.queueSize - event.ok - event.failed),
          lastSyncAt: Date.now(),
        }));
        // Authoritative re-read so we don't drift if the local
        // counter is out of sync with the queue.
        void readQueueSize().then((size) => {
          setStatus((prev) => ({ ...prev, queueSize: size, lastSyncAt: Date.now() }));
        });
      } else if (event.type === "start") {
        setStatus((prev) => ({ ...prev, queueSize: event.queueSize }));
      }
    });

    return () => {
      window.removeEventListener("online", handleOnline);
      window.removeEventListener("offline", handleOffline);
      unsubscribeSync();
    };
  }, []);

  return status;
}
