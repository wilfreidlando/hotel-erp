"use client";

/**
 * useOfflineInit — mount the background sync driver.
 *
 * Side-effect-only hook: registers the `online` and
 * `visibilitychange` listeners (via `startBackgroundSync`) that
 * drain the offline write queue. Should be called once at the root
 * layout, alongside the rest of the app providers.
 *
 * Returns `void` — does not own any state.
 */

import { useEffect } from "react";
import { startBackgroundSync } from "@/lib/offline/sync";

export function useOfflineInit(): void {
  useEffect(() => {
    startBackgroundSync();
  }, []);
}
