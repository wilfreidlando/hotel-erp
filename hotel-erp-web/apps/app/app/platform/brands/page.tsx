import { PlatformShell } from "@/presentation/layouts/platform/platform-shell";
import { PlatformBrandsPage } from "@/features/platform/tenants/platform-brands-page";

export default function Page() {
  return (
    <PlatformShell breadcrumbs={[{ label: "Catalogue", href: "/platform/dashboard" }, { label: "Enseignes" }]}>
      <PlatformBrandsPage />
    </PlatformShell>
  );
}
