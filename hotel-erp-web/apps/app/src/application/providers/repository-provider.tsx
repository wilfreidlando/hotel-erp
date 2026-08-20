/**
 * Repository provider — exposes HTTP or PowerSync implementations
 * of the per-feature repositories.
 *
 *   mode="backoffice" → HTTP (online only)
 *   mode="terminal"   → PowerSync (offline-first)
 *
 * Pages consume data via `useRoomsRepository()` etc., never importing
 * concrete classes.
 *
 * Sprint F1-T2 — extended RepositoryBundle with reservations, folios,
 * housekeeping, maintenance, pos, guests (all 7 entities needed for
 * offline-first reception / F&B / housekeeping). Previously only rooms +
 * establishments were exposed.
 */

"use client";

import * as React from "react";
import { createApiClient } from "@hotel-erp/auth";
import {
  HttpRoomsRepository,
  PowerSyncRoomsRepository,
  HttpEstablishmentsRepository,
  HttpReservationsRepository,
  PowerSyncReservationsRepository,
  HttpMaintenanceRepository,
  PowerSyncMaintenanceRepository,
  HttpFoliosRepository,
  PowerSyncFoliosRepository,
  HttpPosRepository,
  PowerSyncPosRepository,
  HttpPurchasingRepository,
  HttpInventoryRepository,
  PowerSyncInventoryRepository,
  HttpHousekeepingRepository,
  HttpServicesRepository,
  type RoomsRepository,
  type EstablishmentsRepository,
  type ReservationsRepository,
  type MaintenanceRepository,
  type FoliosRepository,
  type PosRepository,
  type PurchasingRepository,
  type InventoryRepository,
  type HousekeepingRepository,
  type ServicesRepository,
} from "@hotel-erp/repositories";
import { useSessionContext } from "@/application/session/session-provider";
import { getPowerSyncDb } from "@/application/offline/power-sync-db";
import { PageSpinner } from "@/presentation/primitives/spinner";

export type RepositoryMode = "backoffice" | "terminal";

export interface RepositoryBundle {
  rooms: RoomsRepository;
  establishments: EstablishmentsRepository;
  // Sprint F1-T2 — extensions
  reservations: ReservationsRepository;
  maintenance: MaintenanceRepository;
  folios: FoliosRepository;
  // Sprint 0.6 — offline-first coverage extension
  pos: PosRepository;
  purchasing: PurchasingRepository;
  inventory: InventoryRepository;
  housekeeping: HousekeepingRepository;
  services: ServicesRepository;
}

const RepositoryContext = React.createContext<RepositoryBundle | null>(null);

export function useRepositoryBundle(): RepositoryBundle {
  const ctx = React.useContext(RepositoryContext);
  if (!ctx) throw new Error("useRepositoryBundle must be used inside <RepositoryProvider>");
  return ctx;
}

export function useRoomsRepository(): RoomsRepository {
  return useRepositoryBundle().rooms;
}

export function useReservationsRepository(): ReservationsRepository {
  return useRepositoryBundle().reservations;
}

export function useMaintenanceRepository(): MaintenanceRepository {
  return useRepositoryBundle().maintenance;
}

export function useFoliosRepository(): FoliosRepository {
  return useRepositoryBundle().folios;
}

export function useEstablishmentsRepository(): EstablishmentsRepository {
  return useRepositoryBundle().establishments;
}

export function usePosRepository(): PosRepository {
  return useRepositoryBundle().pos;
}

export function usePurchasingRepository(): PurchasingRepository {
  return useRepositoryBundle().purchasing;
}

export function useInventoryRepository(): InventoryRepository {
  return useRepositoryBundle().inventory;
}

export function useHousekeepingRepository(): HousekeepingRepository {
  return useRepositoryBundle().housekeeping;
}

export function useServicesRepository(): ServicesRepository {
  return useRepositoryBundle().services;
}

export interface RepositoryProviderProps {
  mode: RepositoryMode;
  terminalId?: string;
  children: React.ReactNode;
}

export function RepositoryProvider({
  mode,
  terminalId,
  children,
}: RepositoryProviderProps) {
  const { session, hydrated } = useSessionContext();
  const [bundle, setBundle] = React.useState<RepositoryBundle | null>(null);

  React.useEffect(() => {
    if (!session) {
      setBundle(null);
      return;
    }
    const client = createApiClient({ session });
    if (mode === "backoffice") {
      setBundle({
        rooms: new HttpRoomsRepository(client),
        establishments: new HttpEstablishmentsRepository(client),
        reservations: new HttpReservationsRepository(client),
        maintenance: new HttpMaintenanceRepository(client),
        folios: new HttpFoliosRepository(client),
        pos: new HttpPosRepository(client),
        purchasing: new HttpPurchasingRepository(client),
        inventory: new HttpInventoryRepository(client),
        housekeeping: new HttpHousekeepingRepository(client),
        services: new HttpServicesRepository(client),
      });
      return;
    }
    // mode === "terminal" — wait for OfflineProvider to publish the DB.
    const check = (): void => {
      const db = getPowerSyncDb();
      if (db) {
        setBundle({
          rooms: new PowerSyncRoomsRepository(db),
          establishments: new HttpEstablishmentsRepository(client),
          reservations: new PowerSyncReservationsRepository(db, {
            terminalId: terminalId ?? "unknown-terminal",
            establishmentId: session.establishmentId ?? "unknown-establishment",
          }),
          maintenance: new PowerSyncMaintenanceRepository(db),
          folios: new PowerSyncFoliosRepository(db, {
            terminalId: terminalId ?? "unknown-terminal",
          }),
          pos: new PowerSyncPosRepository(db, {
            terminalId: terminalId ?? "unknown-terminal",
            userId: session.user.id,
          }),
          purchasing: new HttpPurchasingRepository(client),
          inventory: new PowerSyncInventoryRepository(db, {
            terminalId: terminalId ?? "unknown-terminal",
          }),
          housekeeping: new HttpHousekeepingRepository(client),
          services: new HttpServicesRepository(client),
        });
      } else {
        setTimeout(check, 100);
      }
    };
    check();
  }, [mode, session, terminalId]);

  if (!hydrated) return <PageSpinner label="Chargement…" />;
  if (!bundle) return <PageSpinner label="Initialisation des données…" />;
  return <RepositoryContext.Provider value={bundle}>{children}</RepositoryContext.Provider>;
}