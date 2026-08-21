import { PlatformShell } from "@/presentation/layouts/platform/platform-shell";
import { PlatformBillingPage } from "@/features/platform/billing/platform-billing-page";

export default function Page() {
  return (
    <PlatformShell
      breadcrumbs={[
        { label: "Clients", href: "/platform/dashboard" },
        { label: "Facturation SaaS", href: "/platform/billing" },
        { label: "Factures" },
      ]}
    >
      <PlatformBillingPage />
    </PlatformShell>
  );
}
