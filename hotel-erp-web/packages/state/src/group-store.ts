import * as React from "react";

/**
 * Runtime state of the active group — mirror of
 * `establishment-store.ts` for the group portal.
 *
 * The group has no offline behavior ([niveau-groupe §9](../docs/01-metier/niveau-groupe/README.md#9-comportement-hors-ligne)),
 * so this store is purely a React-side hint to drive the
 * `X-Group-Id` header. The durable source of truth is
 * `Session.groupId` (encrypted at rest, see `session-store.ts`).
 */
export interface GroupState {
  groupId: string | null;
}

let state: GroupState = { groupId: null };
const listeners = new Set<() => void>();
function emit(): void {
  for (const l of listeners) l();
}

export function getGroupState(): GroupState {
  return state;
}

export function setActiveGroup(id: string | null): void {
  if (state.groupId === id) return;
  state = { groupId: id };
  emit();
}

export function useGroupId(): string | null {
  return React.useSyncExternalStore(
    (cb) => {
      listeners.add(cb);
      return () => {
        listeners.delete(cb);
      };
    },
    () => state.groupId,
    () => null,
  );
}
