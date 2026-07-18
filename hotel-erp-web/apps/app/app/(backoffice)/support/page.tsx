import { BackofficeLayout } from "@/presentation/layouts/backoffice-layout";
import SupportPage from "@/features/support/presentation/support-page";

export default function Page() {
  return (
    <BackofficeLayout>
      <SupportPage />
    </BackofficeLayout>
  );
}
