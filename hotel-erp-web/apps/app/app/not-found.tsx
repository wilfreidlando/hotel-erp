"use client";

import Link from "next/link";
import { Button, Card, CardContent } from "@/presentation/primitives";

/**
 * not-found.tsx — Next.js 404 boundary.
 *
 * Premium empty state with a clear path back. We render the same
 * shell on both route groups (backoffice + terminal) so the operator
 * always lands on a calm, branded page.
 */
export default function NotFoundPage() {
  return (
    <main className="mx-auto flex min-h-[60vh] max-w-xl items-center justify-center p-6">
      <Card variant="elevated" className="w-full">
        <CardContent className="space-y-6 p-10 text-center">
          <p className="font-mono text-xs uppercase tracking-[0.3em] text-gold-700">
            Erreur 404
          </p>
          <h1 className="font-display text-display-md text-ink-900">
            Cette page est introuvable
          </h1>
          <p className="mx-auto max-w-md text-sm text-ink-500">
            Le lien que vous avez suivi est peut-être expiré, ou la
            ressource a été déplacée. Revenez au tableau de bord pour
            reprendre votre travail.
          </p>
          <div className="flex justify-center gap-2 pt-2">
            <Button asChild={false} variant="primary" size="md">
              <Link href="/dashboard">Retour au tableau de bord</Link>
            </Button>
          </div>
        </CardContent>
      </Card>
    </main>
  );
}