import { PageSpinner } from "@/components/ui/spinner";

/**
 * Loading boundary for the `(backoffice)` route group.
 *
 * The `(backoffice)/layout.tsx` already renders the sidebar +
 * sticky header, so this boundary only fills the `<main>` content
 * slot. `PageSpinner` carries its own `min-h-[200px]` so the
 * loading indicator is visible even when the underlying page is
 * a small widget (e.g. a 4-row summary card).
 *
 * Server Component — the spinner is pure CSS.
 */
export default function BackofficeLoading() {
  return (
    <div
      className="flex w-full items-center justify-center"
      role="status"
      aria-live="polite"
      aria-label="Chargement"
    >
      <PageSpinner label="Chargement de la page…" />
    </div>
  );
}