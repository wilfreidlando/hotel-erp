"use client";

import { useEffect } from "react";
import Link from "next/link";
import { Button } from "@/components/ui/button";

interface TerminalErrorProps {
  error: Error & { digest?: string };
  reset: () => void;
}

/**
 * Error boundary for the `(terminal)` route group.
 *
 * Terminal routes are offline-first — the layout already mounts an
 * `<OfflineStatusBar />`, but when a render-time error escapes the
 * tree (e.g. an unhandled exception inside the reception board),
 * the offline bar is still useful context: it lets the operator
 * know "your data is still here locally". This boundary therefore
 * renders its own retry banner at the top + a compact message +
 * recovery actions, instead of a full-page takeover that would
 * hide the offline status.
 *
 * The boundary itself MUST be safe to render offline: no hooks
 * touch the network, no i18n provider is required (French is
 * hard-coded — terminals ship with locale=fr).
 */
export default function TerminalError({ error, reset }: TerminalErrorProps) {
  useEffect(() => {
    // eslint-disable-next-line no-console
    console.error("[TerminalError]", error);
    if (process.env.NODE_ENV === "production" && typeof window !== "undefined") {
      window.dispatchEvent(
        new CustomEvent("hotel-erp:error", {
          detail: { error, source: "terminal-error-boundary" },
        }),
      );
    }
  }, [error]);

  return (
    <div className="flex min-h-screen w-full flex-col">
      <div
        role="alert"
        className="sticky top-0 z-40 flex w-full items-center justify-between gap-2 px-3 py-2 text-xs font-medium text-white"
        style={{ backgroundColor: "var(--color-warning)", color: "#1a1a1a" }}
      >
        <span className="flex items-center gap-2">
          <span
            aria-hidden
            className="inline-block h-2 w-2 rounded-full"
            style={{ backgroundColor: "currentColor" }}
          />
          Erreur d'affichage — vos données locales restent disponibles.
        </span>
        <button
          type="button"
          onClick={reset}
          className="rounded bg-black/10 px-2 py-1 text-[10px] font-semibold uppercase tracking-wide hover:bg-black/20"
        >
          Réessayer
        </button>
      </div>

      <div className="flex flex-1 items-center justify-center p-6">
        <div className="flex w-full max-w-md flex-col items-start gap-3">
          <h2 className="text-base font-semibold text-[var(--color-ink)]">
            Une erreur est survenue
          </h2>
          <p className="text-sm text-[var(--color-ink-2)]">
            {error.message?.trim() ||
              "Impossible de charger cet écran. Les informations déjà synchronisées restent consultables hors ligne."}
          </p>
          <div className="flex flex-wrap gap-2">
            <Button onClick={reset}>Réessayer</Button>
            <Button variant="outline" asChild>
              <Link href="/reception">Retour à la réception</Link>
            </Button>
          </div>
        </div>
      </div>
    </div>
  );
}