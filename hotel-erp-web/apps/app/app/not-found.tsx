"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { Button, Card, CardContent } from "@/presentation/primitives";

/**
 * not-found.tsx — Next.js 404 boundary, racine et donc commune aux
 * quatre portails (aucun portail n'a son propre not-found.tsx).
 *
 * Le lien de retour était figé sur `/dashboard` (back-office) — un
 * admin plateforme ou un utilisateur groupe qui atterrit ici depuis
 * une URL invalide sous /platform/* ou /group/* était renvoyé vers un
 * tableau de bord d'un autre portail, où le garde de session le
 * rejette. Le lien suit maintenant le préfixe de l'URL qui a échoué.
 */
function dashboardHrefFor(pathname: string): { href: string; label: string } {
  if (pathname.startsWith("/platform")) {
    return { href: "/platform/dashboard", label: "Retour à la console plateforme" };
  }
  if (pathname.startsWith("/group")) {
    return { href: "/group/dashboard", label: "Retour au tableau de bord groupe" };
  }
  return { href: "/dashboard", label: "Retour au tableau de bord" };
}

export default function NotFoundPage() {
  const pathname = usePathname();
  const { href, label } = dashboardHrefFor(pathname ?? "");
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
              <Link href={href}>{label}</Link>
            </Button>
          </div>
        </CardContent>
      </Card>
    </main>
  );
}