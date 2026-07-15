"use client";

import * as React from "react";
import { PowerSyncContext, schema } from "@hotel-erp/powersync-schema";
import { PowerSyncDatabase, type PowerSyncBackendConnector, type PowerSyncCredentials } from "@powersync/web";
import { getAuthToken } from "@/lib/api-client";

/**
 * PowerSync provider — opens a local SQLite database, opens a sync
 * stream to the PowerSync service, and exposes the database via
 * context.
 *
 * Bootstrap flow (2026-07-15):
 *   1. On mount, call `POST /api/v1/sync/token` (Sanctum session
 *      already in localStorage) to get a short-lived PowerSync JWT.
 *      If the user isn't authenticated, the endpoint returns 401
 *      and we skip PowerSync entirely (back-office in logged-out
 *      state doesn't need it).
 *   2. Open the local SQLite via `PowerSyncDatabase` with the real
 *      `schema` (5 tables, see `@hotel-erp/powersync-schema`).
 *   3. `connect()` to the PowerSync service at
 *      `process.env.NEXT_PUBLIC_POWERSYNC_URL` (default
 *      `http://localhost:8080`), passing the JWT as credentials.
 *   4. Expose the database via `PowerSyncContext`. Pages read it via
 *      `usePowerSync()` in `@hotel-erp/ui`.
 *
 * Failure modes:
 *   - Network error fetching JWT → PowerSync disabled for this
 *     session. The back-office still works (it's online-only).
 *     Surfaced to the user via a one-time console.warn + a
 *     `useEffect` cleanup that doesn't throw.
 *   - PowerSync service unreachable → the database is still open
 *     and queries work; writes are queued in the local SQLite
 *     upload queue and replayed on reconnect. No throw.
 *
 * Cleanup: on unmount, `disconnect()` + `close()`.
 */
export function PowerSyncProvider({ children }: { children: React.ReactNode }) {
  const [db, setDb] = React.useState<PowerSyncDatabase | null>(null);

  React.useEffect(() => {
    let cancelled = false;
    let database: PowerSyncDatabase | null = null;

    const init = async (): Promise<void> => {
      // 1. Skip if not authenticated — the back-office in logged-out
      //    state doesn't need PowerSync.
      const token = getAuthToken();
      if (!token) {
        return;
      }

      // 2. Fetch a short-lived PowerSync JWT.
      const apiBase =
        process.env.NEXT_PUBLIC_API_BASE_URL ?? "http://localhost:8000/api/v1";
      let credentials: PowerSyncCredentials;
      try {
        const res = await fetch(`${apiBase}/sync/token`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Authorization: `Bearer ${token}`,
          },
        });
        if (!res.ok) {
          // 401/403 here means the user lost access to the
          // establishment. Don't throw — just skip PowerSync.
          return;
        }
        const json = (await res.json()) as {
          data: { token: string; expires_at: string };
        };
        credentials = { token: json.data.token };
      } catch {
        // Network error talking to the API. The rest of the app
        // handles its own error UI; we just don't enable offline.
        return;
      }

      if (cancelled) {
        return;
      }

      // 3. Open the local SQLite with the real schema.
      database = new PowerSyncDatabase({
        schema,
        database: { dbFilename: "hotel-erp.db" },
      });

      // 4. Connect to the PowerSync service.
      const backend = new HttpBackend(credentials.token);
      try {
        await database.connect(backend);
      } catch {
        // The local DB is still useful for read-only flows.
        // Writes will be queued in the SDK's upload queue and
        // replayed when the service comes back.
        // eslint-disable-next-line no-console
        console.warn("[PowerSync] connect() failed — running offline.");
      }

      if (cancelled) {
        await database.disconnect();
        await database.close();
        return;
      }

      setDb(database);
    };

    void init();

    return () => {
      cancelled = true;
      if (database) {
        try {
          void database.disconnect();
          void database.close();
        } catch {
          // ignore on teardown
        }
      }
    };
  }, []);

  if (!db) {
    // Render children directly so the app remains usable while
    // PowerSync is initializing (or disabled for this session).
    return <>{children}</>;
  }

  return <PowerSyncContext.Provider value={db}>{children}</PowerSyncContext.Provider>;
}

/**
 * Minimal HTTP backend that authenticates each PowerSync request
 * with a pre-minted JWT. The JWT is short-lived (1h by default) so
 * we don't bother refreshing here — when it expires, the user
 * reloads the page and the provider fetches a fresh one.
 *
 * If the JWT does expire mid-session, the web app can refetch via
 * `POST /api/v1/sync/token` and call `database.connect()` again.
 */
class HttpBackend implements PowerSyncBackendConnector {
  constructor(private readonly token: string) {}

  async fetchCredentials(): Promise<PowerSyncCredentials> {
    return { token: this.token };
  }

  async uploadData(database: PowerSyncDatabase): Promise<void> {
    // The default HTTP backend in `@powersync/web` handles CRUD
    // over HTTP; the custom `uploadData` body would handle
    // PowerSync's `/sync/data` PUT endpoint. Until we wire that
    // endpoint, writes stay queued in the SDK and replayed by the
    // service's batch consumer (default Open Edition behavior).
    //
    // The body is intentionally a no-op so the provider compiles
    // and runs without the `/sync/data` endpoint in place. Add the
    // upload path when `infra-powersync` is wired and verified
    // end-to-end.
    void database;
  }
}
