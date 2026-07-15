"use client";

import { useEffect } from "react";
import Link from "next/link";
import { Button } from "@/components/ui/button";
import { EmptyState } from "@/components/ui/empty-state";

interface AuthErrorProps {
  error: Error & { digest?: string };
  reset: () => void;
}

/**
 * Error boundary for the `(auth)` route group.
 *
 * Auth errors are usually recoverable (bad credentials, expired
 * session, MFA challenge timeout). We surface a clear, branded
 * message and offer two recovery paths:
 *  - `reset()` retries the same route (e.g. transient network
 *    blip on MFA verification).
 *  - `/login` link clears any half-filled form state by reloading
 *    the login page from scratch.
 *
 * Sentry hook identical to the root boundary — keeps observability
 * uniform across the app.
 */
export default function AuthError({ error, reset }: AuthErrorProps) {
  useEffect(() => {
    // eslint-disable-next-line no-console
    console.error("[AuthError]", error);
    if (process.env.NODE_ENV === "production" && typeof window !== "undefined") {
      window.dispatchEvent(
        new CustomEvent("hotel-erp:error", {
          detail: { error, source: "auth-error-boundary" },
        }),
      );
    }
  }, [error]);

  return (
    <div className="flex min-h-[60vh] w-full items-center justify-center p-6">
      <EmptyState
        variant="error"
        title="Erreur d'authentification"
        description={
          error.message?.trim() ||
          "Impossible de charger la page d'authentification. Veuillez réessayer."
        }
        action={
          <div className="flex flex-wrap gap-2">
            <Button onClick={reset}>Réessayer</Button>
            <Button variant="outline" asChild>
              <Link href="/login">Retour à la connexion</Link>
            </Button>
          </div>
        }
      />
    </div>
  );
}