import { BackofficeLayout } from "@/presentation/layouts/backoffice-layout";
import { SubscriptionPage } from "@/features/subscription/presentation/subscription-page";

export default function Page() {
  return (
    <BackofficeLayout>
      <SubscriptionPage />
    </BackofficeLayout>
  );
}
