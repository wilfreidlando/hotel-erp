import { BackofficeLayout } from "@/presentation/layouts/backoffice-layout";
import { RepositoryProvider } from "@/application/providers/repository-provider";

export default function Layout({ children }: { children: React.ReactNode }) {
  return (
    <RepositoryProvider mode="backoffice">
      <BackofficeLayout>{children}</BackofficeLayout>
    </RepositoryProvider>
  );
}
