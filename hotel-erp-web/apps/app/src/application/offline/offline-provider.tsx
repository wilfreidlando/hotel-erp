/**
 * Offline provider — opens the PowerSync database and connects to the
 * sync service.
 *
 * Mounted in the (terminal) route group only. Back-office skips this.
 *
 * Lifecycle:
 *   1. On mount, fetch a short-lived PowerSync JWT from
 *      /api/v1/establishment/sync/token.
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
import { useSessionContext } from "@/application/session/session-provider";
import { setPowerSyncDb } from "./power-sync-db";

class HttpBackend implements PowerSyncBackendConnector {
  constructor(private readonly token: string) {}
  async fetchCredentials(): Promise<PowerSyncCredentials> {
    return {
      token: this.token,
      endpoint: process.env.NEXT_PUBLIC_POWERSYNC_URL ?? "http://localhost:8080",
    };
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
        const apiBase = process.env.NEXT_PUBLIC_API_BASE_URL ?? "http://localhost:8000/api/v1";
        const tokenRes = await fetch(`${apiBase}/establishment/sync/token`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Authorization: `Bearer ${session.token}`,
          },
        });
        if (!tokenRes.ok) {
          setOfflineSync({ kind: "disconnected", reason: `HTTP ${tokenRes.status}` });
          return;
        }
        const json = (await tokenRes.json()) as { data: { token: string } };
        created = createPowerSyncDatabase();
        await created.connect(new HttpBackend(json.data.token));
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
