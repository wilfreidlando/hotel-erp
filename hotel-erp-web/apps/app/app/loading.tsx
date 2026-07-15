import { PageSpinner } from "@/components/ui/spinner";

/**
 * Root loading boundary — fires while the root layout or any
 * un-segmented route under `app/` (outside the three route groups)
 * is being streamed. Mirrors the layout's background to avoid a
 * flash of unstyled content.
 *
 * Server Component by design: there is nothing client-side to do
 * while we wait. Screen readers announce the live region.
 */
export default function RootLoading() {
  return (
    <div
      className="flex min-h-screen w-full items-center justify-center"
      role="status"
      aria-live="polite"
      aria-label="Chargement"
    >
      <PageSpinner label="Chargement…" />
    </div>
  );
}