"use client";

import { useEffect } from "react";
import Link from "next/link";
import { Button } from "@/components/ui/button";

interface BackofficeErrorProps {
  error: Error & { digest?: string };
  reset: () => void;
}

/**
 * Error boundary for the `(backoffice)` route group.
 *
 * Online managers expect a "toast-style" failure surface, not a
 * full-page takeover: the sidebar + header must stay visible so
 * the user can navigate to a different section without losing
 * context. We render a compact, bordered card centered in the
 * `<main>` column (sidebar keeps its width to the left).
 *
 * Sentry hook + dispatch identical to the root boundary for
 * consistent observability.
 */
export default function BackofficeError({ error, reset }: BackofficeErrorProps) {
  useEffect(() => {
    // eslint-disable-next-line no-console
    console.error("[BackofficeError]", error);
    if (process.env.NODE_ENV === "production" && typeof window !== "undefined") {
      window.dispatchEvent(
        new CustomEvent("hotel-erp:error", {
          detail: { error, source: "backoffice-error-boundary" },
        }),
      );
    }
  }, [error]);

  return (
    <div className="flex w-full items-center justify-center p-6">
      <div
        role="alert"
        className="flex w-full max-w-md flex-col items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-6"
      >
        <h2 className="text-base font-semibold text-red-900">Erreur du back-office</h2>
        <p className="text-sm text-red-700">
          {error.message?.trim() ||
            "Une erreur est survenue lors du chargement de cette page. Les autres sections restent accessibles."}
        </p>
        <div className="flex flex-wrap gap-2">
          <Button onClick={reset}>Réessayer</Button>
          <Button variant="outline" asChild>
            <Link href="/dashboard">Retour au tableau de bord</Link>
          </Button>
        </div>
      </div>
    </div>
  );
}