import { PlatformShell } from "@/presentation/layouts/platform/platform-shell";
import PlatformAllSubscriptionsPage from "@/features/platform/subscriptions/platform-all-subscriptions-page";

export default function Page() {
  return (
    <PlatformShell
      breadcrumbs={[
        { label: "Clients", href: "/platform/dashboard" },
        { label: "Souscriptions" },
      ]}
    >
      <PlatformAllSubscriptionsPage />
    </PlatformShell>
  );
}
