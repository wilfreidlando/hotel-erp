"use client";

/**
 * useOfflineStatus — reactive browser network status.
 *
 * Returns `{ online }`. The hook subscribes to the browser
 * `online` / `offline` events and re-renders the consumer when the
 * value flips.
 *
 * ## Why no queue size anymore
 *
 * Pre-2026 the offline write queue lived in a Dexie table owned by
 * `lib/offline`. We replaced that whole layer with PowerSync
 * (see `app/providers/PowerSyncProvider.tsx`), which manages its own
 * upload queue internally and surfaces pending-upload counts through
 * PowerSync's own status hooks (`@powersync/react`).
 *
 * Components that need to know "how many writes are pending" should
 * use PowerSync's status API directly — not this hook. This hook is
 * purely about the browser's network state.
 */

import { useEffect, useState } from "react";

export interface OfflineStatus {
  online: boolean;
}

function readInitial(): OfflineStatus {
  // Default to `online` during SSR so we never render a degraded UI
  // on the server. The effect below corrects this on mount.
  if (typeof navigator === "undefined") return { online: true };
  return { online: navigator.onLine };
}

export function useOfflineStatus(): OfflineStatus {
  const [status, setStatus] = useState<OfflineStatus>(readInitial);

  useEffect(() => {
    if (typeof window === "undefined") return;

    const handleOnline = (): void => setStatus({ online: true });
    const handleOffline = (): void => setStatus({ online: false });

    // Sync once on mount in case the initial render happened before
    // the navigator state was observable.
    setStatus({ online: navigator.onLine });

    window.addEventListener("online", handleOnline);
    window.addEventListener("offline", handleOffline);
    return () => {
      window.removeEventListener("online", handleOnline);
      window.removeEventListener("offline", handleOffline);
    };
  }, []);

  return status;
}
