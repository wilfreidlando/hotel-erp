import { Suspense } from "react";
import { PlatformShell } from "@/presentation/layouts/platform/platform-shell";
import { PageSpinner } from "@/presentation/primitives";
import PlatformTenantsPage from "@/features/platform/tenants/platform-tenants-page";

export default function Page() {
  return (
    <PlatformShell breadcrumbs={[{ label: "Clients", href: "/platform/dashboard" }, { label: "Établissements" }]}>
      <Suspense fallback={<PageSpinner label="Chargement des établissements…" />}>
        <PlatformTenantsPage />
      </Suspense>
    </PlatformShell>
  );
}
