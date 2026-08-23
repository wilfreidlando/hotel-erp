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
 *
 * `HttpBackend.uploadData()` (chantier 5, Lot 2, ADR-0050) — c'était
 * un stub vide jusqu'au 18 août 2026 (« Writes are queued by the SDK
 * and replayed on the next connect » — faux, PowerSync ne rejoue rien
 * tout seul). C'est désormais le seul point de remontée réel :
 *   1. Vide (sans jamais l'uploader) la file native PowerSync
 *      (`ps_crud`) — les tables métier restent synchronisées
 *      normalement (pas de `localOnly`), donc toute écriture locale
 *      alimente aussi cette file interne ; elle grossirait
 *      indéfiniment si personne ne l'appelait jamais (ADR-0050 §2.1).
 *   2. Draine `pending_mutations` — la vraie file applicative — dans
 *      l'ordre (O19), une ligne à la fois, vers l'endpoint que la
 *      ligne porte déjà, avec l'en-tête `Idempotency-Key`.
 *   3. Une ligne n'est retirée de la file **qu'après confirmation
 *      explicite du serveur** (O16) — jamais avant, jamais sur
 *      simple absence d'erreur réseau.
 */

"use client";

import * as React from "react";
import {
  createPowerSyncDatabase,
  setOfflineSync,
  setOfflinePendingWrites,
  markOfflineSyncedNow,
} from "@hotel-erp/offline";
import type {
  PowerSyncDatabase,
  AbstractPowerSyncDatabase,
  PowerSyncBackendConnector,
  PowerSyncCredentials,
} from "@powersync/web";
import { ApiError, type HotelErpClient } from "@hotel-erp/api-client";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import { setPowerSyncDb } from "./power-sync-db";

/**
 * Nombre maximal de tentatives avant qu'une ligne cesse d'être
 * retentée automatiquement à chaque `uploadData()`. Elle reste en
 * base (jamais purgée sans confirmation, O16) et visible via son
 * statut `failed` — une reprise manuelle reste possible, mais on
 * arrête de marteler un serveur qui rejette la même écriture en
 * boucle.
 */
const MAX_AUTO_RETRY_ATTEMPTS = 10;

interface PendingMutationRow {
  id: string;
  establishment_id: string;
  terminal_id: string | null;
  endpoint: string;
  method: string;
  payload: string;
  idempotency_key: string;
  created_at: string;
  attempts: number;
  last_error: string | null;
  status: "pending" | "syncing" | "synced" | "failed";
}

class HttpBackend implements PowerSyncBackendConnector {
  constructor(
    private readonly token: string,
    private readonly endpoint: string,
    private readonly client: HotelErpClient,
  ) {}

  async fetchCredentials(): Promise<PowerSyncCredentials> {
    return { token: this.token, endpoint: this.endpoint };
  }

  async uploadData(db: AbstractPowerSyncDatabase): Promise<void> {
    // 1. Vider (sans l'envoyer) la file native PowerSync — voir
    // ADR-0050 §2.1. `complete()` sans argument confirme localement
    // le vidage, sans écrire de write-checkpoint serveur.
    for (;;) {
      const batch = await db.getCrudBatch();
      if (!batch) break;
      await batch.complete();
    }

    // 2. Draine la vraie file applicative, dans l'ordre de création
    // (O19). Les lignes déjà en échec sont retentées, jusqu'au
    // plafond de tentatives.
    const rows = await db.getAll<PendingMutationRow>(
      `SELECT * FROM pending_mutations
       WHERE status IN ('pending', 'failed') AND attempts < ?
       ORDER BY created_at ASC`,
      [MAX_AUTO_RETRY_ATTEMPTS],
    );

    if (rows.length === 0) {
      await this.refreshSyncStatus(db);
      return;
    }

    setOfflineSync({ kind: "uploading", pending: rows.length });

    for (const row of rows) {
      await db.execute("UPDATE pending_mutations SET status = 'syncing' WHERE id = ?", [row.id]);

      try {
        await this.client.http.fetchJson(
          row.endpoint,
          {
            method: row.method,
            body: row.method === "DELETE" ? undefined : row.payload,
            headers: { "Idempotency-Key": row.idempotency_key },
          },
        );
        // O16 — retirée seulement après confirmation explicite (2xx).
        await db.execute("DELETE FROM pending_mutations WHERE id = ?", [row.id]);
      } catch (err) {
        // O17 — un échec de remontée n'est jamais silencieux : la
        // ligne reste visible (statut `failed`, `last_error`), le
        // compteur d'opérations en attente ne redescend pas pour
        // elle. La distinction "rejet métier définitif" vs "panne
        // réseau transitoire" est propre à chaque domaine (taxonomie
        // `reason_code`, ADR-0050 §2.3) — au niveau générique, les
        // deux cas restent en file et sont retentés jusqu'au plafond.
        const message = err instanceof ApiError
          ? `HTTP ${err.status}`
          : err instanceof Error
            ? err.message
            : String(err);
        await db.execute(
          "UPDATE pending_mutations SET status = 'failed', attempts = attempts + 1, last_error = ? WHERE id = ?",
          [message, row.id],
        );
      }
    }

    await this.refreshSyncStatus(db);
  }

  /**
   * Recalcule l'état de synchronisation affiché sur tous les écrans
   * terminal (O18, `.claude/rules/interfaces.md`). La dernière
   * synchronisation n'est marquée réussie que lorsque le compteur
   * revient réellement à zéro (preuve #5, offline-powersync.md §8.4)
   * — pas simplement parce qu'une tentative a eu lieu.
   *
   * Défaut 2 (Chantier 5, audit du 20 août 2026) — l'alarme rouge non
   * masquable (`kind: "error"`) se déclenchait dès que `pending > 0`,
   * y compris juste après une reconnexion : une file non vide à cet
   * instant est le fonctionnement **nominal** (le badge « N saisies à
   * transmettre » l'exprime déjà, en langage métier, sans alarmer) —
   * pas un échec. Distingue désormais les lignes simplement en
   * attente/en cours de nouvelle tentative des lignes **bloquées**
   * (`status = 'failed'` ET tentatives épuisées) : seules ces
   * dernières justifient l'alarme, une reprise manuelle étant alors
   * réellement nécessaire.
   */
  private async refreshSyncStatus(db: AbstractPowerSyncDatabase): Promise<void> {
    const row = await db.get<{ n: number }>(
      "SELECT COUNT(*) AS n FROM pending_mutations WHERE status != 'synced'",
    );
    const pending = row?.n ?? 0;
    setOfflinePendingWrites(pending);

    const stuckRow = await db.get<{ n: number }>(
      "SELECT COUNT(*) AS n FROM pending_mutations WHERE status = 'failed' AND attempts >= ?",
      [MAX_AUTO_RETRY_ATTEMPTS],
    );
    const stuck = stuckRow?.n ?? 0;

    if (stuck > 0) {
      setOfflineSync({
        kind: "error",
        error: `${stuck} opération(s) bloquée(s) après ${MAX_AUTO_RETRY_ATTEMPTS} tentatives — reprise manuelle nécessaire`,
      });
      return;
    }

    if (pending === 0) {
      markOfflineSyncedNow();
    }
    setOfflineSync({ kind: "connected", since: Date.now() });
  }
}

/**
 * Défaut 1 (Chantier 5, audit du 20 août 2026) — `setOfflinePendingWrites`
 * n'était appelé que depuis `refreshSyncStatus()`, elle-même invoquée
 * uniquement depuis `uploadData()` — que PowerSync n'appelle que
 * lorsqu'il est connecté. Une écriture faite hors-ligne s'empilait
 * bien dans `pending_mutations`, mais le compteur (O18, censé la
 * refléter en continu) restait à zéro jusqu'à la reconnexion.
 *
 * Requête réactive PowerSync (`db.watch`, même patron que les
 * repositories de `packages/repositories`) sur `pending_mutations` :
 * se met à jour à chaque écriture locale, **avant** toute tentative
 * de remontée — en ligne comme hors-ligne, puisqu'elle porte sur la
 * base SQLite locale, jamais sur le réseau.
 */
async function watchPendingWritesCount(
  db: AbstractPowerSyncDatabase,
  signal: AbortSignal,
): Promise<void> {
  try {
    for await (const rows of db.watch(
      "SELECT COUNT(*) AS n FROM pending_mutations WHERE status != 'synced'",
      [],
      { signal },
    )) {
      const count = (rows as unknown as Array<{ n: number }>)[0]?.n ?? 0;
      setOfflinePendingWrites(count);
    }
  } catch {
    // Le signal d'annulation interrompt la boucle à la fermeture du
    // provider (démontage, changement de session) — pas une panne.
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
    const watchController = new AbortController();

    void (async () => {
      try {
        setOfflineSync({ kind: "connecting" });
        const client = createApiClient({ session });
        const credentials = await client.powerSync.issueCredentials();
        const endpoint =
          credentials.data?.powersync_url ?? process.env.NEXT_PUBLIC_POWERSYNC_URL ?? "http://localhost:8080";
        created = createPowerSyncDatabase();
        await created.connect(new HttpBackend(credentials.data!.token, endpoint, client));
        if (cancelled) {
          await created.disconnect();
          return;
        }
        setPowerSyncDb(created);
        setOfflineSync({ kind: "connected", since: Date.now() });
        // Défaut 1 — compteur d'opérations en attente reflété en
        // continu, indépendamment de la connectivité réseau.
        void watchPendingWritesCount(created, watchController.signal);
      } catch (err) {
        // Chantier 5 (23 août 2026) — ce catch avalait l'erreur sans
        // jamais la journaliser : un échec de connexion PowerSync
        // (mauvaise URL, JWT invalide, service injoignable) ne
        // laissait absolument aucune trace exploitable, y compris en
        // développement. Trouvé en vérifiant réellement ce chantier
        // en navigateur — un échec silencieux ici avait rendu la
        // panne de configuration `NEXT_PUBLIC_POWERSYNC_URL`
        // indétectable jusqu'ici.
        console.error("[offline] PowerSync connect failed:", err);
        setOfflineSync({ kind: "error", error: "connect failed" });
      }
    })();

    return () => {
      cancelled = true;
      watchController.abort();
      if (created) {
        void created.disconnect();
        setPowerSyncDb(null);
      }
    };
  }, [session]);

  return <>{children}</>;
}
