import Link from "next/link";
import { Button } from "@/components/ui/button";
import { EmptyState } from "@/components/ui/empty-state";

/**
 * 404 boundary for the `(terminal)` route group.
 *
 * Terminal operators should never see a "home" link — they don't
 * have a dashboard. Bouncing back to the reception board (the
 * default landing for terminals) keeps the operator oriented.
 */
export default function TerminalNotFound() {
  return (
    <div className="flex min-h-screen w-full items-center justify-center p-6">
      <EmptyState
        title="Page introuvable"
        description="L'écran demandé n'existe pas sur ce terminal."
        action={
          <Button asChild>
            <Link href="/reception">Retour à la réception</Link>
          </Button>
        }
      />
    </div>
  );
}