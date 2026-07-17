import { PlatformShell } from "@/presentation/layouts/platform/platform-shell";
import { PlatformPlansPage } from "@/features/platform/plans/platform-plans-page";

export default function Page() {
  return (
    <PlatformShell breadcrumbs={[{ label: "Catalogue", href: "/platform/dashboard" }, { label: "Plans" }]}>
      <PlatformPlansPage />
    </PlatformShell>
  );
}
