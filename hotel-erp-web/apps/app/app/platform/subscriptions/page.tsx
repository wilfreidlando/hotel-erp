import { PlatformShell } from "@/presentation/layouts/platform/platform-shell";
import PlatformSubscriptionsPage from "@/features/platform/subscriptions/platform-subscriptions-page";

export default function Page() {
  return (
    <PlatformShell breadcrumbs={[{ label: "Pilotage", href: "/platform/dashboard" }, { label: "Abonnement" }]}>
      <PlatformSubscriptionsPage />
    </PlatformShell>
  );
}
