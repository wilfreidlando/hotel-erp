import { Skeleton } from "@/components/ui/skeleton";

/**
 * Loading boundary for the `(terminal)` route group.
 *
 * Two pieces, both designed for small field tablets (reception,
 * housekeeping, maintenance):
 *  1. A slim indeterminate progress bar at the top of the screen
 *     so the user knows a route is being fetched (no skeleton
 *     motion alone is too easy to mistake for a frozen screen
 *     under sunlight or with a dirty glove).
 *  2. A vertical stack of skeleton rows that approximates the
 *     shape of a terminal list (one header line + N rows of
 *     56px tall placeholders). This matches the reception board
 *     and housekeeping grid, which are the two terminal pages
 *     live today.
 *
 * Server Component — pure CSS animation, no JS shipped to the
 * client while we wait.
 */
export default function TerminalLoading() {
  return (
    <div className="flex min-h-screen w-full flex-col">
      <div
        className="relative h-1 w-full overflow-hidden bg-[var(--color-surface-2)]"
        role="status"
        aria-live="polite"
        aria-label="Chargement"
      >
        <div className="animate-terminal-progress absolute inset-y-0 left-0 w-1/3 bg-[var(--color-accent)]" />
      </div>

      <div className="flex-1 space-y-4 p-4">
        <Skeleton height={28} width="55%" />
        <Skeleton height={14} width="35%" />

        <div className="space-y-2 pt-4">
          {Array.from({ length: 6 }).map((_, i) => (
            <Skeleton key={i} height={56} />
          ))}
        </div>
      </div>
    </div>
  );
}