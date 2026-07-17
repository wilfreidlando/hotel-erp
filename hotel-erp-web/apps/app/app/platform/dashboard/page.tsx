import { PlatformShell } from "@/presentation/layouts/platform/platform-shell";
import PlatformDashboardPage from "@/features/platform/dashboard/platform-dashboard-page";

export default function Page() {
  return (
    <PlatformShell breadcrumbs={[{ label: "Vue d'ensemble" }]}>
      <PlatformDashboardPage />
    </PlatformShell>
  );
}
