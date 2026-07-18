import { BackofficeLayout } from "@/presentation/layouts/backoffice-layout";
import AccountPage from "@/features/account/account-page";

export default function Page() {
  return (
    <BackofficeLayout>
      <AccountPage />
    </BackofficeLayout>
  );
}
