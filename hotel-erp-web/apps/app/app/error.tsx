"use client";

import { useEffect } from "react";
import Link from "next/link";
import { Button } from "@/components/ui/button";
import { EmptyState } from "@/components/ui/empty-state";

interface RootErrorProps {
  error: Error & { digest?: string };
  reset: () => void;
}

/**
 * Root error boundary — last line of defense.
 *
 * Triggered when an unhandled exception escapes the root layout or
 * any un-segmented route. Per AGENTS.md §Observability, the error
 * MUST be routed through a Sentry-compatible hook so production
 * crashes are reportable. The hook lives in `useEffect` so it only
 * runs in the browser and never during SSR.
 *
 * Two recovery paths:
 *  - `reset()` — re-renders the failed segment in place (cheap, may
 *                fail again if the root cause is unchanged).
 *  - `/` link   — bounces back to the landing redirect → dashboard
 *                (forces a clean route resolution).
 */
export default function RootError({ error, reset }: RootErrorProps) {
  useEffect(() => {
    // eslint-disable-next-line no-console
    console.error("[RootErrorBoundary]", error);
    if (process.env.NODE_ENV === "production" && typeof window !== "undefined") {
      window.dispatchEvent(
        new CustomEvent("hotel-erp:error", {
          detail: { error, source: "root-error-boundary" },
        }),
      );
    }
  }, [error]);

  return (
    <div className="flex min-h-screen w-full items-center justify-center p-6">
      <EmptyState
        variant="error"
        title="Une erreur est survenue"
        description={
          error.message?.trim() ||
          "L'application a rencontré une erreur inattendue. Nos équipes en ont été informées."
        }
        action={
          <div className="flex flex-wrap gap-2">
            <Button onClick={reset}>Réessayer</Button>
            <Button variant="outline" asChild>
              <Link href="/">Retour à l'accueil</Link>
            </Button>
          </div>
        }
      />
    </div>
  );
}