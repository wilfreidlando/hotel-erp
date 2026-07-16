import * as React from "react";

export type SyncState =
  | { kind: "idle" }
  | { kind: "connecting" }
  | { kind: "connected"; since: number }
  | { kind: "disconnected"; reason: string }
  | { kind: "uploading"; pending: number }
  | { kind: "error"; error: string };

export interface OfflineState {
  sync: SyncState;
  pendingWrites: number;
  lastSyncAt: number | null;
}

let state: OfflineState = {
  sync: { kind: "idle" },
  pendingWrites: 0,
  lastSyncAt: null,
};
const listeners = new Set<() => void>();
function emit(): void {
  for (const l of listeners) l();
}

export function getOfflineState(): OfflineState {
  return state;
}

export function setOfflineSync(sync: SyncState): void {
  state = { ...state, sync };
  emit();
}

export function setOfflinePendingWrites(n: number): void {
  if (state.pendingWrites === n) return;
  state = { ...state, pendingWrites: n };
  emit();
}

export function markOfflineSyncedNow(): void {
  state = { ...state, lastSyncAt: Date.now() };
  emit();
}

export function useOfflineState(): OfflineState {
  return React.useSyncExternalStore(
    (cb) => {
      listeners.add(cb);
      return () => {
        listeners.delete(cb);
      };
    },
    () => state,
    () => state,
  );
}
