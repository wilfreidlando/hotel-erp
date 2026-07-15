"use client";

/**
 * Terminal layout — full-screen, mobile-first.
 *
 * Used by reception, housekeeping, restaurant, maintenance. No
 * sidebar (limited screen real estate), the navigation lives in
 * each route's header.
 *
 * The terminal layer is the only place where the offline-first
 * pipeline is active:
 *   - `useOfflineInit()` mounts the background sync driver
 *     (canonical hook, task #3). Idempotent — safe to mount here
 *     even though Providers also wires it.
 *   - `<OfflineStatusBar />` is the sticky top-of-screen pill
 *     that surfaces online/offline + queue depth. Hidden when
 *     online and queue is empty. Uses the design tokens
 *     (`var(--color-danger)`, `var(--color-warning)`).
 *
 * The whole (terminal) tree is client-rendered — terminal pages
 * are interactive by nature and there is no useful server-side
 * work to do here. Auth, locale and TanStack Query providers are
 * all already mounted higher up in `app/providers/Providers.tsx`.
 */
import { useOfflineInit } from "@/hooks/use-offline-init";
import { OfflineStatusBar } from "@/components/offline/offline-status-bar";

export default function TerminalLayout({ children }: { children: React.ReactNode }) {
  useOfflineInit();

  return (
    <div className="min-h-screen bg-white">
      <OfflineStatusBar />
      <div className="mx-auto flex min-h-screen w-full max-w-2xl flex-col">
        {children}
      </div>
    </div>
  );
}
