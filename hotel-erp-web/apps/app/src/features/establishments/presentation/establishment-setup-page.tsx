"use client";

import { useEffect, useState, useCallback } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { ChevronLeft } from "lucide-react";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import type { EstablishmentSetupView } from "@hotel-erp/api-client";
import { SetupChecklist } from "./setup/setup-checklist";
import { SetupHeader } from "./setup/setup-header";
import { SetupPauseDialog } from "./setup/setup-pause-dialog";
import { SetupSkeleton } from "./setup/setup-skeleton";
import { SetupError } from "./setup/setup-error";
import { SetupEmptyState } from "./setup/setup-empty-state";

/**
 * Chantier 16 — Vague 3 (UI premium).
 *
 * Écran de mise en exploitation d'un établissement. Orchestre le
 * chargement de l'état (établissement + checklist P1), les six états
 * d'écran obligatoires (chargement, vide, erreur, droit refusé,
 * données périmées, hors-ligne explicite) et les actions de cycle
 * de vie (activer, mettre en pause avec motif et date).
 *
 * Direction visuelle (D-041/D-044) : interface presque monochrome,
 * couleur saturée réservée à l'information d'état, chasse fixe pour
 * les chiffres porteurs de sens (numéro d'étape, compteurs
 * bâtiments/étages/politiques, dates).
 *
 * Référence : ADR-0043 §3.3, processus P1 niveau Établissement.
 */
export function EstablishmentSetupPage({ establishmentId }: { establishmentId: string }) {
  const { session } = useSessionContext();
  const router = useRouter();
  const [view, setView] = useState<EstablishmentSetupView | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<{ kind: "network" | "forbidden" | "not_found" | "stale" | "unknown"; message: string; staleSince?: string } | null>(null);
  const [pauseDialogOpen, setPauseDialogOpen] = useState(false);

  const load = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const client = createApiClient({ session });
      const response = await client.establishments.getSetup(establishmentId);
      setView(response.data);
    } catch (err: unknown) {
      const status =
        typeof err === "object" && err !== null && "status" in err
          ? (err as { status?: number }).status
          : undefined;
      if (status === 403) {
        setError({ kind: "forbidden", message: "Vous n'avez pas le droit d'accéder à cette page." });
      } else if (status === 404) {
        setError({ kind: "not_found", message: "Cet établissement n'existe pas ou a été archivé." });
      } else if (status === 0 || status === undefined) {
        setError({ kind: "network", message: "Connexion impossible au serveur. Vérifiez votre réseau et réessayez." });
      } else {
        setError({ kind: "unknown", message: "Une erreur est survenue. Réessayez dans un instant." });
      }
    } finally {
      setIsLoading(false);
    }
  }, [establishmentId, session]);

  useEffect(() => {
    void load();
  }, [load]);

  const handleActivate = useCallback(async () => {
    if (!view) return;
    try {
      const client = createApiClient({ session });
      await client.establishments.activate(view.establishment.id);
      await load();
      router.refresh();
    } catch (err: unknown) {
      const message =
        typeof err === "object" && err !== null && "message" in err
          ? String((err as { message?: unknown }).message)
          : "Activation impossible.";
      setError({ kind: "unknown", message });
    }
  }, [view, session, load, router]);

  const handlePause = useCallback(
    async (reason: string, reopenAt: string | null) => {
      if (!view) return;
      try {
        const client = createApiClient({ session });
        await client.establishments.pause(view.establishment.id, { reason, reopen_at: reopenAt });
        setPauseDialogOpen(false);
        await load();
        router.refresh();
      } catch (err: unknown) {
        const message =
          typeof err === "object" && err !== null && "message" in err
            ? String((err as { message?: unknown }).message)
            : "Mise en pause impossible.";
        setError({ kind: "unknown", message });
      }
    },
    [view, session, load, router],
  );

  // Chargement structurel (pas un vide trompeur).
  if (isLoading) {
    return <SetupSkeleton />;
  }

  if (error) {
    return <SetupError kind={error.kind} message={error.message} onRetry={load} />;
  }

  if (!view) {
    return (
      <SetupEmptyState
        title="Aucune donnée à afficher"
        description="L'établissement n'a pas pu être chargé. Réessayez, ou revenez à la liste."
        action={{ label: "Retour aux établissements", href: "/establishments" }}
      />
    );
  }

  // Données périmées (snapshot > 60s) — avertissement non bloquant.
  const staleSince = view.fetched_at ? new Date(view.fetched_at) : null;
  const isStale = staleSince !== null && Date.now() - staleSince.getTime() > 60_000;

  const completedCount = view.checklist.filter((item) => item.state === "complete").length;
  const totalCount = view.checklist.length;
  const allComplete = completedCount === totalCount;

  return (
    <div className="mx-auto max-w-6xl px-8 py-10">
      <Link
        href="/establishments"
        className="inline-flex items-center gap-1.5 text-mention text-ink-muted hover:text-ink-900 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-500 focus-visible:ring-offset-2 focus-visible:ring-offset-paper rounded"
      >
        <ChevronLeft className="size-3.5" aria-hidden="true" />
        Retour aux établissements
      </Link>
      <div className="mt-4">
        <SetupHeader
          establishment={view.establishment}
          completedCount={completedCount}
          totalCount={totalCount}
          allComplete={allComplete}
          isStale={isStale}
          staleSince={staleSince}
          onActivate={handleActivate}
          onPause={() => setPauseDialogOpen(true)}
          onRetry={load}
        />

        <SetupChecklist items={view.checklist} allComplete={allComplete} />

        <SetupPauseDialog
          open={pauseDialogOpen}
          onClose={() => setPauseDialogOpen(false)}
          onConfirm={handlePause}
          establishmentName={view.establishment.name}
        />
      </div>
    </div>
  );
}
