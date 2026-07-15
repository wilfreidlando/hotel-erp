"use client";

/**
 * useOfflineInit — wire PowerSync + browser online listeners.
 *
 * Call once at the root of the (terminal) layout. The hook:
 *
 *   1. Starts a passive connection to the PowerSync service if one
 *      isn't already open. PowerSync itself is opened by the
 *      `PowerSyncProvider` higher in the tree; this hook is the
 *      "side effect" companion that bridges the browser online/offline
 *      events into PowerSync's `disconnect()` / `connect()` lifecycle.
 *
 *   2. No-op if PowerSync is not configured (e.g. SSR, tests, or
 *      environments where the JWT fetch failed).
 *
 * Returns `void` — does not own any state. Pair with `useOfflineStatus`
 * for UI feedback.
 */

import { useEffect } from "react";

interface PowerSyncDatabaseLike {
  connect(backend: unknown): Promise<void>;
  disconnect(): Promise<void>;
}

interface PowerSyncHandle {
  database: PowerSyncDatabaseLike | null;
  backend: unknown;
}

function tryGetPowerSync(): PowerSyncHandle | null {
  // PowerSync stores the live database in React context. To avoid a
  // hard dependency on the @powersync/react tree at the (backoffice)
  // root, we look for a globally-exposed handle. The PowerSyncProvider
  // mounts first and, on success, exposes `window.__hotelErpPowerSync`.
  if (typeof window === "undefined") return null;
  const w = window as unknown as { __hotelErpPowerSync?: PowerSyncHandle };
  return w.__hotelErpPowerSync ?? null;
}

export function useOfflineInit(): void {
  useEffect(() => {
    if (typeof window === "undefined") return;

    const handleOnline = (): void => {
      const handle = tryGetPowerSync();
      if (handle?.database && handle.backend) {
        void handle.database.connect(handle.backend).catch(() => {
          // PowerSync already surfaces connect failures via its own
          // status hooks; nothing for us to do here.
        });
      }
    };
    const handleOffline = (): void => {
      const handle = tryGetPowerSync();
      if (handle?.database) {
        void handle.database.disconnect().catch(() => {
          // Same as above.
        });
      }
    };

    window.addEventListener("online", handleOnline);
    window.addEventListener("offline", handleOffline);
    return () => {
      window.removeEventListener("online", handleOnline);
      window.removeEventListener("offline", handleOffline);
    };
  }, []);
}
