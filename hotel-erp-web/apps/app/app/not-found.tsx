import Link from "next/link";
import { Button } from "@/components/ui/button";
import { EmptyState } from "@/components/ui/empty-state";

/**
 * Root 404 — fires when no other route group matches the URL.
 *
 * Server Component: 404s are static, no client interactivity needed.
 * The button uses `asChild` so the underlying `<a>` is the Next.js
 * `<Link>` (client-side navigation, prefetched).
 */
export default function RootNotFound() {
  return (
    <div className="flex min-h-screen w-full items-center justify-center p-6">
      <EmptyState
        title="Page introuvable"
        description="La page que vous cherchez n'existe pas ou a été déplacée."
        action={
          <Button asChild>
            <Link href="/dashboard">Retour au tableau de bord</Link>
          </Button>
        }
      />
    </div>
  );
}