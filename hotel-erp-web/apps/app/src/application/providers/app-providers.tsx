/**
 * Application-wide provider tree. Composed once at the root layout.
 * The route-group layouts inject their own <RepositoryProvider mode=...>.
 *
 * Order matters: outer → inner.
 *
 *   ErrorBoundary            — render-time failures
 *     QueryClientProvider    — TanStack Query (server state)
 *       I18nProvider         — locale + dictionary (synchronous)
 *         SessionProvider   — encrypted session
 *           NetworkProvider — browser online/offline
 *             ToastProvider — notifications
 *
 * <RepositoryProvider> and <OfflineProvider> live in the route-group
 * layouts, NOT here — the back-office doesn't need PowerSync.
 */

"use client";

import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { useState } from "react";
import { SessionProvider } from "@/application/session/session-provider";
import { NetworkProvider } from "@/application/network/network-provider";
import { ToastProvider } from "@/presentation/primitives/toast";
import { ErrorBoundary } from "@/presentation/boundaries/error-boundary";
import { I18nProvider } from "@/i18n/i18n";

export function AppProviders({ children }: { children: React.ReactNode }) {
  const [queryClient] = useState(() => new QueryClient({
    defaultOptions: {
      queries: { staleTime: 30_000, gcTime: 5 * 60_000, refetchOnWindowFocus: false },
      mutations: { retry: false },
    },
  }));

  return (
    <ErrorBoundary>
      <QueryClientProvider client={queryClient}>
        <I18nProvider>
          <SessionProvider>
            <NetworkProvider>
              <ToastProvider>{children}</ToastProvider>
            </NetworkProvider>
          </SessionProvider>
        </I18nProvider>
      </QueryClientProvider>
    </ErrorBoundary>
  );
}
