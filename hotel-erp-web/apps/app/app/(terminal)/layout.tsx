import { TerminalLayout } from "@/presentation/layouts/terminal-layout";
import { RepositoryProvider } from "@/application/providers/repository-provider";
import { OfflineProvider } from "@/application/offline/offline-provider";

/**
 * Terminal layout composition. Order matters:
 *   OfflineProvider → opens PowerSync DB, publishes it via power-sync-db.ts
 *   RepositoryProvider (terminal) → reads that DB and wires PowerSync repos
 *   TerminalLayout → auth guard + chrome
 */
export default function Layout({ children }: { children: React.ReactNode }) {
  return (
    <OfflineProvider>
      <RepositoryProvider mode="terminal">
        <TerminalLayout>{children}</TerminalLayout>
      </RepositoryProvider>
    </OfflineProvider>
  );
}
