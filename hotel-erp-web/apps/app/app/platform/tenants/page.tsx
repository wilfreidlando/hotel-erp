import { PlatformShell } from "@/presentation/layouts/platform/platform-shell";
import PlatformTenantsPage from "@/features/platform/tenants/platform-tenants-page";

export default function Page() {
  return (
    <PlatformShell breadcrumbs={[{ label: "Clients", href: "/platform/dashboard" }, { label: "Tenants" }]}>
      <PlatformTenantsPage />
    </PlatformShell>
  );
}
