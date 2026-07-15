import Link from "next/link";
import { Button } from "@/components/ui/button";
import { EmptyState } from "@/components/ui/empty-state";

/**
 * 404 boundary for the `(auth)` route group.
 *
 * Bounces the user back to `/login` instead of the dashboard,
 * because the `(auth)` group is mounted independently of the
 * back-office session — a stale link to a password-reset page
 * should not leak the visitor into a logged-in route.
 */
export default function AuthNotFound() {
  return (
    <div className="flex min-h-[60vh] w-full items-center justify-center p-6">
      <EmptyState
        title="Page introuvable"
        description="La page d'authentification demandée n'existe pas ou n'est plus disponible."
        action={
          <Button asChild>
            <Link href="/login">Se connecter</Link>
          </Button>
        }
      />
    </div>
  );
}