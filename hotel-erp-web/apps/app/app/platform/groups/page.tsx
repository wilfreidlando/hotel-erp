import { PlatformShell } from "@/presentation/layouts/platform/platform-shell";
import { PlatformGroupsPage } from "@/features/platform/tenants/platform-groups-page";

export default function Page() {
  return (
    <PlatformShell breadcrumbs={[{ label: "Catalogue", href: "/platform/dashboard" }, { label: "Groupes" }]}>
      <PlatformGroupsPage />
    </PlatformShell>
  );
}
