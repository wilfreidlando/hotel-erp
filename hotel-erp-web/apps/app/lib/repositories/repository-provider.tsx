"use client";

/**
 * RepositoryProvider — context that exposes the right repository
 * implementation per route group (Vol.3 §10.2).
 *
 * Today both `(backoffice)` and `(terminal)` bind an HTTP repository
 * because PowerSync repositories are not yet implemented. When the
 * offline modules land (Phase 1+, see `AGENTS.md` phased delivery),
 * the provider will switch on `mode` and instantiate the matching
 * `PowerSync*Repository` for the terminal group.
 *
 * Usage:
 *   // app/(terminal)/layout.tsx
 *   <RepositoryProvider mode="terminal">...</RepositoryProvider>
 *
 *   // inside a page:
 *   const reservations = useRepositoryReservations();
 *   const res = await reservations.list({ status: "CONFIRMED" });
 */

import * as React from "react";

import { HttpRoomsRepository } from "./http-rooms-repository";
import { HttpReservationsRepository } from "./http-reservations-repository";
import { HttpCheckInRepository } from "./http-check-in-repository";
import { HttpEstablishmentsRepository } from "./http-establishments-repository";
import type { RoomsRepository } from "./contracts";
import type { ReservationsRepository } from "./contract-reservations";
import type { CheckInRepository } from "./contract-check-in";
import type { EstablishmentsRepository } from "./contract-establishments";

export type RepositoryMode = "backoffice" | "terminal";

/**
 * Bundle of every repository exposed by the provider. Pages should
 * `use*Repository()` helpers below to access them, never destructure
 * the context directly.
 */
export interface RepositoryBundle {
  rooms: RoomsRepository;
  establishments: EstablishmentsRepository;
  reservations: ReservationsRepository;
  checkIn: CheckInRepository;
}

const RepositoryContext = React.createContext<RepositoryBundle | null>(null);

export interface RepositoryProviderProps {
  mode: RepositoryMode;
  children: React.ReactNode;
}

/**
 * Provider. Pick the right set of repositories per `mode`. Today both
 * modes use HTTP implementations; the offline-first wiring lands when
 * PowerSync repositories are implemented (Phase 1+).
 */
export function RepositoryProvider({ mode, children }: RepositoryProviderProps) {
  const bundle = React.useMemo<RepositoryBundle>(() => {
    // Placeholder for future mode-specific bindings. Once
    // `PowerSyncReservationsRepository` etc. exist, branch here:
    //   - mode === "terminal" → PowerSyncXxxRepository
    //   - mode === "backoffice" → HttpXxxRepository
    void mode;
    return {
      rooms: new HttpRoomsRepository(),
      establishments: new HttpEstablishmentsRepository(),
      reservations: new HttpReservationsRepository(),
      checkIn: new HttpCheckInRepository(),
    };
  }, [mode]);

  return <RepositoryContext.Provider value={bundle}>{children}</RepositoryContext.Provider>;
}

/**
 * Returns the raw repository bundle. Use the specialised hooks below
 * unless you really need all four at once.
 */
export function useRepositoryBundle(): RepositoryBundle {
  const bundle = React.useContext(RepositoryContext);
  if (!bundle) {
    throw new Error(
      "useRepositoryBundle must be used inside <RepositoryProvider>. " +
        "Wrap the relevant route group layout with the provider.",
    );
  }
  return bundle;
}

export function useRoomsRepository(): RoomsRepository {
  return useRepositoryBundle().rooms;
}

export function useEstablishmentsRepository(): EstablishmentsRepository {
  return useRepositoryBundle().establishments;
}

export function useReservationsRepository(): ReservationsRepository {
  return useRepositoryBundle().reservations;
}

export function useCheckInRepository(): CheckInRepository {
  return useRepositoryBundle().checkIn;
}