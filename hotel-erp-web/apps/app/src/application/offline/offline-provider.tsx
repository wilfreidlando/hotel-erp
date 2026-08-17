/**
 * Offline provider — opens the PowerSync database and connects to the
 * sync service.
 *
 * Mounted in the (terminal) route group only. Back-office skips this.
 *
 * Lifecycle:
 *   1. On mount, issue a short-lived PowerSync JWT via
 *      `client.powerSync.issueCredentials()` (@hotel-erp/api-client) —
 *      était un fetch direct vers /establishment/sync/token, dupliquant
 *      l'auth/base URL déjà gérées par le client. Corrigé lors de
 *      l'audit portails/api-client.
 *   2. Open the local SQLite database.
 *   3. connect() with the JWT.
 *   4. Status changes go through the offline store.
 */

"use client";

import * as React from "react";
import {
  createPowerSyncDatabase,
  setOfflineSync,
} from "@hotel-erp/offline";
import type {
  PowerSyncDatabase,
  AbstractPowerSyncDatabase,
  PowerSyncBackendConnector,
  PowerSyncCredentials,
} from "@powersync/web";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import { setPowerSyncDb } from "./power-sync-db";

class HttpBackend implements PowerSyncBackendConnector {
  constructor(private readonly token: string, private readonly endpoint: string) {}
  async fetchCredentials(): Promise<PowerSyncCredentials> {
    return { token: this.token, endpoint: this.endpoint };
  }
  async uploadData(_db: AbstractPowerSyncDatabase): Promise<void> {
    // Writes are queued by the SDK and replayed on the next connect.
  }
}

export function OfflineProvider({ children }: { children: React.ReactNode }) {
  const { session } = useSessionContext();

  React.useEffect(() => {
    if (!session) {
      setPowerSyncDb(null);
      return;
    }
    let cancelled = false;
    let created: PowerSyncDatabase | null = null;

    void (async () => {
      try {
        setOfflineSync({ kind: "connecting" });
        const client = createApiClient({ session });
        const credentials = await client.powerSync.issueCredentials();
        const endpoint =
          credentials.data?.powersync_url ?? process.env.NEXT_PUBLIC_POWERSYNC_URL ?? "http://localhost:8080";
        created = createPowerSyncDatabase();
        await created.connect(new HttpBackend(credentials.data!.token, endpoint));
        if (cancelled) {
          await created.disconnect();
          return;
        }
        setPowerSyncDb(created);
        setOfflineSync({ kind: "connected", since: Date.now() });
      } catch {
        setOfflineSync({ kind: "error", error: "connect failed" });
      }
    })();

    return () => {
      cancelled = true;
      if (created) {
        void created.disconnect();
        setPowerSyncDb(null);
      }
    };
  }, [session]);

  return <>{children}</>;
}
