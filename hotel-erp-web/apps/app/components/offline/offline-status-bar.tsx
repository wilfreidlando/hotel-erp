"use client";

import { useTranslations } from "next-intl";
import { cn } from "@/lib/utils";
import { useOfflineStatus } from "@/hooks/use-offline-status";

/**
 * Slim top-of-screen bar — only visible when offline OR when the
 * write queue is non-empty. Lives in the `(terminal)` layout, above
 * every terminal page (reception, housekeeping, …).
 *
 * Three states:
 *   - online + queue empty  → hidden
 *   - online + queue > 0    → yellow bar + spinner + "X en attente"
 *   - offline               → red bar  + "Hors ligne — enregistrées localement"
 *
 * The bar is sticky and z-elevated so it stays visible while the
 * underlying page scrolls.
 */
export function OfflineStatusBar() {
  const t = useTranslations("offline.statusBar");
  const { online, queueSize } = useOfflineStatus();

  if (online && queueSize === 0) return null;

  const isOffline = !online;

  return (
    <div
      role="status"
      aria-live="polite"
      data-state={isOffline ? "offline" : "queue"}
      className={cn(
        "sticky top-0 z-40 flex w-full items-center justify-center gap-2 px-3 py-1.5 text-xs font-medium",
        "shadow-[0_1px_2px_rgba(0,0,0,0.08)]",
      )}
      style={{
        backgroundColor: isOffline ? "var(--color-danger)" : "var(--color-warning)",
        color: isOffline ? "#ffffff" : "#1a1a1a",
      }}
    >
      {isOffline ? (
        <>
          <OfflineDot />
          <span>{t("offline")}</span>
        </>
      ) : (
        <>
          <SpinnerDot />
          <span>{t("queued", { count: queueSize })}</span>
        </>
      )}
    </div>
  );
}

function OfflineDot() {
  return (
    <span
      aria-hidden
      className="inline-block h-2 w-2 rounded-full"
      style={{ backgroundColor: "currentColor", opacity: 0.9 }}
    />
  );
}

function SpinnerDot() {
  return (
    <svg
      aria-hidden
      width="12"
      height="12"
      viewBox="0 0 24 24"
      className="animate-spin"
    >
      <circle
        cx="12"
        cy="12"
        r="10"
        stroke="currentColor"
        strokeWidth="3"
        fill="none"
        opacity={0.25}
      />
      <path
        d="M22 12a10 10 0 0 1-10 10"
        stroke="currentColor"
        strokeWidth="3"
        strokeLinecap="round"
        fill="none"
      />
    </svg>
  );
}
