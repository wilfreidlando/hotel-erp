"use client";

import * as React from "react";

/**
 * Tiny client island for the "Retry" button on the offline fallback
 * page. The rest of `app/offline/page.tsx` is a server component so
 * the page is fully renderable from the precache; the button just
 * needs `window.location.reload()` and is therefore the only piece
 * that has to run on the client.
 *
 * Props:
 *   - label: the button text. The page passes the localised
 *     `common.retry` string so the copy stays in sync with the
 *     rest of the app.
 */
export function OfflineRetryButton({ label }: { label: string }) {
  const handleClick = React.useCallback(() => {
    // The reload will go through the SW, which will re-evaluate
    // navigation strategy (NetworkFirst → offline page if still down).
    if (typeof window !== "undefined") {
      window.location.reload();
    }
  }, []);

  return (
    <button
      type="button"
      onClick={handleClick}
      className="inline-flex h-11 items-center justify-center rounded-md px-6 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2"
      style={{
        backgroundColor: "var(--color-accent)",
        color: "var(--color-surface)",
      }}
      onMouseEnter={(e) => {
        e.currentTarget.style.backgroundColor = "var(--color-accent-hover)";
      }}
      onMouseLeave={(e) => {
        e.currentTarget.style.backgroundColor = "var(--color-accent)";
      }}
      data-testid="offline-retry"
    >
      {label}
    </button>
  );
}
