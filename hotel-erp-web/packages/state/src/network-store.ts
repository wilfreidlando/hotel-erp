/**
 * Network store — vanilla observable, zero-dep.
 * Replaces the 13 `window.dispatchEvent("hotel-erp:*")` call sites.
 */

import * as React from "react";

export interface NetworkState {
  online: boolean;
  lastChangedAt: number | null;
}

const initial: NetworkState = {
  online: typeof navigator === "undefined" ? true : navigator.onLine,
  lastChangedAt: null,
};

let state: NetworkState = initial;
const listeners = new Set<() => void>();
function emit(): void {
  for (const l of listeners) l();
}

export function getNetworkState(): NetworkState {
  return state;
}

export function setNetworkOnline(online: boolean): void {
  if (state.online === online) return;
  state = { online, lastChangedAt: Date.now() };
  emit();
}

export function useNetworkStatus(): NetworkState {
  return React.useSyncExternalStore(
    (cb) => {
      listeners.add(cb);
      return () => {
        listeners.delete(cb);
      };
    },
    () => state,
    () => initial,
  );
}

export function useNetworkOnline(): boolean {
  return useNetworkStatus().online;
}
