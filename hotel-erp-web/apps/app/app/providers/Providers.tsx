"use client";

import { QueryClientProvider } from "@tanstack/react-query";
import { useState } from "react";
import { PowerSyncProvider } from "./PowerSyncProvider";
import { ToastProvider } from "@/components/ui/toast";
import { ErrorBoundary } from "@/components/ui/error-boundary";
import { OfflineIndicator } from "@hotel-erp/ui";
import { AuthProvider } from "@/components/auth/auth-provider";
import { ThemeProvider } from "@/components/theme/theme-provider";
import { makeQueryClient } from "@/lib/query-client";

/**
 * Wraps the app with the cross-cutting providers:
 *   - ErrorBoundary (catches render-time errors in the tree)
 *   - TanStack Query (online data fetching)
 *   - ThemeProvider (light / dark / system) — outermost so the rest
 *     of the tree can react to theme changes (e.g. via `useTheme()`)
 *   - AuthProvider (session + user)
 *   - PowerSync (offline-first sync, only used in (terminal) routes)
 *   - ToastProvider (notifications)
 *   - OfflineIndicator (visible in (terminal) routes)
 */
export function Providers({ children }: { children: React.ReactNode }) {
  const [queryClient] = useState(() => makeQueryClient());

  return (
    <ErrorBoundary>
      <QueryClientProvider client={queryClient}>
        <ThemeProvider>
          <AuthProvider>
            <PowerSyncProvider>
              <ToastProvider>
                <OfflineIndicator />
                {children}
              </ToastProvider>
            </PowerSyncProvider>
          </AuthProvider>
        </ThemeProvider>
      </QueryClientProvider>
    </ErrorBoundary>
  );
}
