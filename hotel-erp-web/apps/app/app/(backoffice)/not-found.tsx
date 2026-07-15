import Link from "next/link";
import { Button } from "@/components/ui/button";
import { EmptyState } from "@/components/ui/empty-state";

/**
 * 404 boundary for the `(backoffice)` route group.
 *
 * Spec from AGENTS.md: "Page introuvable dans le back-office".
 * Single recovery path — back to the dashboard — because back-
 * office managers never need a public 404 (no external links to
 * stale back-office URLs expected).
 */
export default function BackofficeNotFound() {
  return (
    <div className="flex w-full items-center justify-center p-6">
      <EmptyState
        title="Page introuvable dans le back-office"
        description="La page que vous cherchez n'existe pas, a été archivée ou vous n'y avez pas accès."
        action={
          <Button asChild>
            <Link href="/dashboard">Retour au tableau de bord</Link>
          </Button>
        }
      />
    </div>
  );
}