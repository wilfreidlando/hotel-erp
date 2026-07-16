"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { WifiOff, Wifi, RefreshCw } from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { useSessionContext } from "@/application/session/session-provider";
import { useNetworkOnline } from "@hotel-erp/state";
import { PageSpinner, Button } from "@/presentation/primitives";

/**
 * Terminal layout — mobile-first, full-screen.
 * Used by reception, housekeeping, restaurant, maintenance.
 */
export function TerminalLayout({ children }: { children: React.ReactNode }) {
  const { session, hydrated, signOut } = useSessionContext();
  const router = useRouter();
  const online = useNetworkOnline();
  const [now, setNow] = React.useState<string>("");
  const [refreshing, setRefreshing] = React.useState(false);

  React.useEffect(() => {
    if (hydrated && !session) {
      router.replace("/login");
    }
  }, [hydrated, session, router]);

  React.useEffect(() => {
    const tick = (): void => {
      setNow(
        new Intl.DateTimeFormat("fr-FR", {
          hour: "2-digit",
          minute: "2-digit",
        }).format(new Date()),
      );
    };
    tick();
    const id = window.setInterval(tick, 30_000);
    return () => window.clearInterval(id);
  }, []);

  const handleRefresh = async (): Promise<void> => {
    setRefreshing(true);
    // Trigger a soft refresh; consumers can re-fetch via TanStack Query.
    window.location.reload();
    setRefreshing(false);
  };

  if (!hydrated || !session) {
    return <PageSpinner label="Chargement…" />;
  }

  return (
    <div className="min-h-screen bg-canvas">
      {/* Status bar */}
      <header
        className={cn(
          "sticky top-0 z-20 flex h-12 items-center justify-between border-b border-ink-100 px-4 backdrop-blur-md",
          online ? "bg-canvas/80" : "bg-ruby-50/80",
        )}
      >
        <div className="flex items-center gap-2">
          <div
            className={cn(
              "h-2 w-2 rounded-full",
              online ? "bg-emerald-500" : "bg-ruby-500",
              online && "animate-pulse",
            )}
            aria-hidden
          />
          <span className="text-xs font-medium tracking-tight text-ink-700">
            {online ? "En ligne" : "Hors ligne"}
          </span>
          <span className="text-xs tabular-nums text-ink-400">{now}</span>
        </div>
        <div className="flex items-center gap-1">
          <Button
            size="sm"
            variant="ghost"
            onClick={handleRefresh}
            isLoading={refreshing}
            leftIcon={online ? <Wifi className="h-3.5 w-3.5" /> : <WifiOff className="h-3.5 w-3.5" />}
          >
            Sync
          </Button>
          <Button
            size="sm"
            variant="ghost"
            onClick={async () => {
              await signOut();
              router.push("/login");
            }}
          >
            Sortie
          </Button>
        </div>
      </header>

      <div className="mx-auto flex min-h-[calc(100vh-3rem)] w-full max-w-2xl flex-col gap-6 p-4">
        {children}
      </div>
    </div>
  );
}
