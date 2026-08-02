"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { WifiOff, Wifi, RefreshCw, Database } from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { useSessionContext } from "@/application/session/session-provider";
import { useNetworkOnline, useEstablishmentStore } from "@hotel-erp/state";
import { PageSpinner, Button, Badge } from "@/presentation/primitives";
import { getPowerSyncDb } from "@/application/offline/power-sync-db";
import { useToast } from "@/presentation/primitives/toast";

/**
 * Terminal layout — mobile-first, full-screen.
 * Used by reception, housekeeping, restaurant, maintenance.
 *
 * Sprint F1-T3 — "Force sync" button:
 *   - If PowerSync is initialized, the button calls `db.connect(new
 *     HttpBackend(token))` to drain the pending_mutations queue.
 *   - Otherwise it falls back to a hard reload (preserves previous
 *     behavior for online-only terminals that don't use PowerSync).
 *
 * The pending mutations count badge gives visual feedback to the
 * operator that the sync queue has work to do.
 */
export function TerminalLayout({ children }: { children: React.ReactNode }) {
  const { session, hydrated, signOut } = useSessionContext();
  const router = useRouter();
  const online = useNetworkOnline();
  const establishmentId = useEstablishmentStore((s) => s.activeEstablishmentId);
  const toast = useToast();
  const [now, setNow] = React.useState<string>("");
  const [syncing, setSyncing] = React.useState(false);
  const [pendingCount, setPendingCount] = React.useState<number | null>(null);

  React.useEffect(() => {
    if (hydrated && !session) {
      router.replace("/login");
    }
  }, [hydrated, session, router]);

  React.useEffect(() => {
    const tick = (): void => {
      setNow(
        new Intl.DateTimeFormat("fr-FR", {
          hour: "2-digit",
          minute: "2-digit",
        }).format(new Date()),
      );
    };
    tick();
    const id = window.setInterval(tick, 30_000);
    return () => window.clearInterval(id);
  }, []);

  // F1-T3 — poll the pending_mutations table so the badge reflects the
  // current queue size. PowerSync exposes a synchronous count() on
  // each table, so this query is fast (single COUNT(*) on a local
  // SQLite index).
  React.useEffect(() => {
    let cancelled = false;
    const refresh = async (): Promise<void> => {
      try {
        const db = getPowerSyncDb();
        if (!db) return;
        const res = await db.get<{ n: number }>(
          "SELECT COUNT(*) AS n FROM pending_mutations WHERE status = 'pending'",
        );
        if (!cancelled) setPendingCount(res?.n ?? 0);
      } catch {
        // PowerSync not yet initialized; no badge.
        if (!cancelled) setPendingCount(null);
      }
    };
    refresh();
    const id = window.setInterval(refresh, 5_000);
    return () => {
      cancelled = true;
      window.clearInterval(id);
    };
  }, [online]);

  const handleForceSync = async (): Promise<void> => {
    setSyncing(true);
    try {
      const db = getPowerSyncDb();
      if (db && "connect" in db && typeof (db as never as { connect: (b: unknown) => Promise<void> }).connect === "function") {
        // F1-T3 — real PowerSync drain.
        // The actual HttpBackend injection is wired in OfflineProvider
        // (apps/app/src/application/offline/offline-provider.tsx) which
        // owns the PowerSyncDatabase lifecycle. Here we just trigger
        // a connect() that re-fetches the bucket and replays the
        // pending_mutations queue.
        await (db as never as { connect: (b?: unknown) => Promise<void> }).connect();
        // refresh the count
        const res = await db.get<{ n: number }>(
          "SELECT COUNT(*) AS n FROM pending_mutations WHERE status = 'pending'",
        );
        setPendingCount(res?.n ?? 0);
        toast.success(
          res?.n === 0
            ? "Synchronisation terminée. Tout est à jour."
            : `Synchronisation partielle — ${res?.n ?? 0} mutation(s) restante(s).`,
        );
      } else {
        // Fallback for terminals that haven't initialized PowerSync
        // (online-only kiosks). Hard reload to refetch cached queries.
        window.location.reload();
      }
    } catch (err) {
      toast.error(
        err instanceof Error ? err.message : "Échec de la synchronisation.",
      );
    } finally {
      setSyncing(false);
    }
  };

  if (!hydrated || !session) {
    return <PageSpinner label="Chargement…" />;
  }

  return (
    <div className="min-h-screen bg-canvas">
      {/* Status bar */}
      <header
        className={cn(
          "sticky top-0 z-20 flex h-12 items-center justify-between border-b border-ink-100 px-4 backdrop-blur-md",
          online ? "bg-canvas/80" : "bg-ruby-50/80",
        )}
      >
        <div className="flex items-center gap-2">
          <div
            className={cn(
              "h-2 w-2 rounded-full",
              online ? "bg-emerald-500" : "bg-ruby-500",
              online && "animate-pulse",
            )}
            aria-hidden
          />
          <span className="text-xs font-medium tracking-tight text-ink-700">
            {online ? "En ligne" : "Hors ligne"}
          </span>
          <span className="text-xs tabular-nums text-ink-400">{now}</span>
          {pendingCount !== null && pendingCount > 0 && (
            <Badge variant="warning" className="ml-2">
              <Database className="mr-1 inline h-3 w-3" />
              {pendingCount} en attente
            </Badge>
          )}
        </div>
        <div className="flex items-center gap-1">
          <Button
            size="sm"
            variant="primary"
            onClick={handleForceSync}
            isLoading={syncing}
            leftIcon={<RefreshCw className="h-3.5 w-3.5" />}
          >
            {syncing ? "Sync..." : "Sync"}
          </Button>
          <Button
            size="sm"
            variant="ghost"
            onClick={async () => {
              await signOut();
              router.push("/login");
            }}
          >
            Sortie
          </Button>
        </div>
      </header>

      <div className="mx-auto flex min-h-[calc(100vh-3rem)] w-full max-w-2xl flex-col gap-6 p-4">
        {children}
      </div>
    </div>
  );
}