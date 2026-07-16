import * as React from "react";

export interface EstablishmentState {
  establishmentId: string | null;
}

let state: EstablishmentState = { establishmentId: null };
const listeners = new Set<() => void>();
function emit(): void {
  for (const l of listeners) l();
}

export function getEstablishmentState(): EstablishmentState {
  return state;
}

export function setActiveEstablishment(id: string | null): void {
  if (state.establishmentId === id) return;
  state = { establishmentId: id };
  emit();
}

export function useEstablishmentId(): string | null {
  return React.useSyncExternalStore(
    (cb) => {
      listeners.add(cb);
      return () => {
        listeners.delete(cb);
      };
    },
    () => state.establishmentId,
    () => null,
  );
}
