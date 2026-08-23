"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { RefreshCw, Database } from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { useOfflineState } from "@hotel-erp/offline";
import { useSessionContext } from "@/application/session/session-provider";
import { useNetworkOnline, useEstablishmentId, setActiveEstablishment } from "@hotel-erp/state";
import { PageSpinner, Button, Badge } from "@/presentation/primitives";
import { getPowerSyncDb } from "@/application/offline/power-sync-db";
import { useToast } from "@/presentation/primitives/toast";

/**
 * Terminal layout — mobile-first, full-screen.
 * Used by reception, housekeeping, restaurant, maintenance.
 *
 * Indicateur de synchronisation (O18, `.claude/rules/interfaces.md`)
 * — état, saisies en attente, heure de la dernière réussite, jamais
 * masquable en cas d'échec. Chantier 5, Lot 2 : la source de vérité
 * est désormais `useOfflineState()` (`@hotel-erp/offline`), alimentée
 * par `uploadData()` — ce composant maintenait auparavant son propre
 * sondage local de `pending_mutations`, un quatrième mécanisme d'état
 * déconnecté des trois autres déjà en place (statut de connexion,
 * `status-store`, et le badge lui-même).
 */
export function TerminalLayout({ children }: { children: React.ReactNode }) {
  const { session, hydrated, signOut } = useSessionContext();
  const router = useRouter();
  const online = useNetworkOnline();
  const establishmentId = useEstablishmentId();
  const offline = useOfflineState();
  const toast = useToast();
  const [now, setNow] = React.useState<string>("");
  const [syncing, setSyncing] = React.useState(false);

  const pendingCount = offline.pendingWrites;
  const syncFailed = offline.sync.kind === "error";

  React.useEffect(() => {
    if (hydrated && !session) {
      router.replace("/login");
    }
  }, [hydrated, session, router]);

  // Chantier 5 (23 août 2026) — le magasin `establishment-store`
  // (@hotel-erp/state) n'était jamais alimenté sur cette surface :
  // seul `backoffice-layout.tsx` appelait `setActiveEstablishment()`.
  // Un accès direct au Terminal (sans être d'abord passé par le
  // back-office dans la même session navigateur) laissait
  // `useEstablishmentId()` à `null` indéfiniment — chaque écran
  // Terminal qui en dépend (réception, check-in, check-out) restait
  // silencieusement à zéro résultat, sans jamais interroger le
  // repository. Violait aussi « aucune surface ne dépend d'une
  // autre » (`.claude/rules/interfaces.md`) : le Terminal ne peut pas
  // dépendre d'un effet de bord déclenché par le back-office.
  React.useEffect(() => {
    setActiveEstablishment(session?.establishmentId ?? null);
  }, [session]);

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

  const lastSyncLabel = offline.lastSyncAt
    ? new Intl.DateTimeFormat("fr-FR", { hour: "2-digit", minute: "2-digit" }).format(
        new Date(offline.lastSyncAt),
      )
    : null;

  const handleForceSync = async (): Promise<void> => {
    setSyncing(true);
    try {
      const db = getPowerSyncDb();
      if (db && "connect" in db && typeof (db as never as { connect: (b?: unknown) => Promise<void> }).connect === "function") {
        // `connect()` sans argument réutilise le connecteur déjà
        // enregistré (OfflineProvider) et déclenche son `uploadData()`
        // — c'est lui qui met à jour `useOfflineState()`, cette
        // fonction n'a plus besoin de requêter la base elle-même.
        await (db as never as { connect: (b?: unknown) => Promise<void> }).connect();
      } else {
        // Fallback for terminals that haven't initialized PowerSync
        // (online-only kiosks). Hard reload to refetch cached queries.
        window.location.reload();
        return;
      }
    } catch {
      toast.error("Vos saisies n'ont pas pu être transmises. Nouvel essai automatique dès que possible.");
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
          online && !syncFailed ? "bg-canvas/80" : "bg-ruby-50/80",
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
          {pendingCount > 0 && (
            <Badge variant="warning" className="ml-2">
              <Database className="mr-1 inline h-3 w-3" />
              {pendingCount} saisie{pendingCount > 1 ? "s" : ""} à transmettre
            </Badge>
          )}
          <span className="hidden text-xs text-ink-400 sm:inline">
            {lastSyncLabel ? `Transmis à ${lastSyncLabel}` : "Aucune transmission pour l'instant"}
          </span>
        </div>
        <div className="flex items-center gap-1">
          <Button
            size="sm"
            variant="primary"
            onClick={handleForceSync}
            isLoading={syncing}
            leftIcon={<RefreshCw className="h-3.5 w-3.5" />}
          >
            {syncing ? "Transmission en cours…" : "Transmettre"}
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

      {/* Échec de remontée — jamais masquable (`.claude/rules/interfaces.md`),
          reste affiché tant que la file n'est pas revenue à zéro. */}
      {syncFailed && (
        <div
          role="alert"
          className="sticky top-12 z-10 flex items-center gap-2 border-b border-ruby-200 bg-ruby-100 px-4 py-2 text-xs font-medium text-ruby-800"
        >
          <Database className="h-3.5 w-3.5 shrink-0" aria-hidden />
          Vos saisies ne sont pas encore transmises. Elles restent en sécurité sur cet appareil — nouvel essai automatique dès que possible.
        </div>
      )}

      <div className="mx-auto flex min-h-[calc(100vh-3rem)] w-full max-w-2xl flex-col gap-6 p-4">
        {children}
      </div>
    </div>
  );
}